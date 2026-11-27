<?php
declare(strict_types=1);

namespace app\service;

/**
 * 从财务系统前台购物车页面抓取真实分组名称。
 *
 * 部分财务站点通过 API 只返回「分组 1 / 分组 2」这类名称，
 * 但 /cart 页面会显示一级（fid）与二级（gid）分组的真实名称，
 * 这里读取页面并建立 gid => 名称 的映射，供批量上架时使用。
 */
class CartScraperService
{
    private const TIMEOUT = 15;

    /**
     * @return array{first:array<int,string>,second:array<int,array{fid:int,name:string}>,names:array<int,string>,children:array<int,array<int,string>>,visible:array<int,array<int,int>|null>,visible_ids:array<int,bool>,at:int,requests:int}
     */
    public function scrapeGroups(string $baseUrl): array
    {
        $base = rtrim(trim($baseUrl), '/');
        // 兼容供应商地址里误填了 /api 的情况。
        $base = preg_replace('#/api$#i', '', $base);
        if ('' === $base) {
            throw new \RuntimeException('供应商缺少站点地址');
        }

        $home     = $this->fetch($base . '/cart');
        $requests = 1;
        if ('' === $home) {
            // 部分站点有 WAF，偶发 502/超时，重试两次。
            for ($i = 0; $i < 2 && '' === $home; $i++) {
                usleep(500000);
                $home = $this->fetch($base . '/cart');
                $requests++;
            }
        }
        if ('' === $home) {
            throw new \RuntimeException('无法访问上游购物车页面：' . $base . '/cart（上游可能开启了防爬或暂时不可用）');
        }

        $first  = [];
        $second = [];
        $this->parseGroups($home, $first, $second);

        // sky 主题（zovps 等）在首页就列出所有一级/二级分组，不必再逐页请求。
        $standardTheme = false !== strpos($home, 'firstgroup_item');

        // 逐个一级分组抓取其下的二级分组。
        foreach ($standardTheme ? array_keys($first) : [] as $fid) {
            $html = $this->fetch($base . '/cart?fid=' . (int) $fid);
            $requests++;
            if ('' === $html) {
                // 偶发超时重试一次，避免把某个一级分组下的二级分组漏掉。
                $html = $this->fetch($base . '/cart?fid=' . (int) $fid);
                $requests++;
            }
            if ('' !== $html) {
                $this->parseGroups($html, $first, $second, (int) $fid);
            }
        }

        // 逐个二级分组抓取商品 pid，用于判断上游是「已上架」还是「隐藏/下架」。
        $visible = [];
        $visibleIds = [];
        $failed = 0;
        // sky 主题首页已包含全部商品，且站点常有 WAF，逐个 gid 请求容易被封；
        // 这类站点只抓分组名称，不抓商品可见性。
        foreach ($standardTheme ? $second : [] as $gid => $row) {
            if ($failed >= 3) {
                // 连续失败说明站点在限流，停止后续请求，避免触发更严格的封禁。
                $visible[$gid] = null;
                continue;
            }
            $fid  = (int) $row['fid'];
            $html = $this->fetch($base . '/cart?fid=' . $fid . '&gid=' . (int) $gid);
            $requests++;
            if ('' === $html) {
                usleep(400000);
                $html = $this->fetch($base . '/cart?fid=' . $fid . '&gid=' . (int) $gid);
                $requests++;
            }
            if ('' === $html) {
                $visible[$gid] = null;
                $failed++;
                continue;
            }
            $failed = 0;
            $pids = $this->parseProductIds($html);
            $visible[$gid] = $pids;
            foreach ($pids as $pid) {
                $visibleIds[$pid] = true;
            }
        }

        $names    = [];
        $children = [];
        foreach ($second as $gid => $row) {
            $fid    = (int) $row['fid'];
            $parent = $first[$fid] ?? '';
            $names[$gid] = '' !== $parent ? $parent . ' / ' . $row['name'] : $row['name'];
            $children[$fid][$gid] = $row['name'];
        }
        if (!$names) {
            throw new \RuntimeException('未能从购物车页面解析到分组，请检查页面结构是否变化');
        }

        return [
            'first'    => $first,
            'second'   => $second,
            'names'       => $names,
            'children'    => $children,
            'visible'     => $visible,
            'visible_ids' => $visibleIds,
            'at'          => time(),
            'requests'    => $requests,
        ];
    }

    /**
     * 解析页面分组（兼容标准财务主题与 sky 主题）。
     *
     * @param array<int,string> $first
     * @param array<int,array{fid:int,name:string}> $second
     */
    private function parseGroups(string $html, array &$first, array &$second, ?int $fallbackFid = null): void
    {
        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $xp = new \DOMXPath($doc);

        // 1) 标准财务主题：firstgroup_item / secondgroup_item
        foreach ($xp->query('//*[contains(@class,"firstgroup_item")]') as $node) {
            $a = $xp->query('.//a[contains(@href,"fid=")]', $node)->item(0);
            if (!$a || !preg_match('/[?&]fid=(\d+)/', $a->getAttribute('href'), $m)) {
                continue;
            }
            $name = $this->text($a->textContent);
            $fid  = (int) $m[1];
            if ($fid > 0 && '' !== $name && !isset($first[$fid])) {
                $first[$fid] = $name;
            }
        }
        foreach ($xp->query('//*[contains(@class,"secondgroup_item")]') as $node) {
            $a = $xp->query('.//a[contains(@href,"gid=")]', $node)->item(0);
            if (!$a) {
                continue;
            }
            $this->addSecond($a->getAttribute('href'), $this->text($a->textContent), $second, $fallbackFid);
        }

        // 2) sky 主题（如 zovps）：sky-cart-menu-item > sky-cart-menu-title + sky-cart-submenu-item
        foreach ($xp->query('//*[contains(@class,"sky-cart-menu-item")]') as $block) {
            $titleNode = $xp->query('.//*[contains(@class,"sky-cart-menu-title")]', $block)->item(0);
            $title     = $titleNode ? $this->text($titleNode->textContent) : '';
            foreach ($xp->query('.//a[contains(@class,"sky-cart-submenu-item")]', $block) as $a) {
                $href = $a->getAttribute('href');
                $h5   = $xp->query('.//h5', $a)->item(0);
                $name = $this->text($h5 ? $h5->textContent : $a->textContent);
                $gid  = $this->addSecond($href, $name, $second, $fallbackFid);
                if ($gid > 0 && '' !== $title) {
                    $fid = (int) ($second[$gid]['fid'] ?? 0);
                    if ($fid > 0 && !isset($first[$fid])) {
                        $first[$fid] = $title;
                    }
                }
            }
        }

        // 3) 通用兜底：任何带 fid+gid 的非商品链接
        foreach ($xp->query('//a[contains(@href,"gid=")]') as $a) {
            $class = strtolower($a->getAttribute('class'));
            if (false !== strpos($class, 'product') || false !== strpos($class, 'list-')) {
                continue;
            }
            $this->addSecond($a->getAttribute('href'), $this->text($a->textContent), $second, $fallbackFid);
        }
    }

    /**
     * @param array<int,array{fid:int,name:string}> $second
     */
    private function addSecond(string $href, string $name, array &$second, ?int $fallbackFid = null): int
    {
        if (!preg_match('/[?&]gid=(\d+)/', $href, $mg)) {
            return 0;
        }
        $gid = (int) $mg[1];
        if ($gid <= 0 || '' === trim($name) || isset($second[$gid])) {
            return $gid;
        }
        $fid = preg_match('/[?&]fid=(\d+)/', $href, $mf) ? (int) $mf[1] : (int) $fallbackFid;
        $second[$gid] = ['fid' => $fid, 'name' => trim($name)];
        return $gid;
    }

    /**
     * 解析页面上的商品 pid（购物车「立即购买」链接）。
     *
     * @return array<int,int>
     */
    private function parseProductIds(string $html): array
    {
        if (!preg_match_all('/configureproduct(?:&amp;|&)pid=(\d+)/i', $html, $matches)) {
            return [];
        }
        return array_values(array_unique(array_map('intval', $matches[1])));
    }

    private function text(string $html): string
    {
        return trim(html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8'));
    }

    private function fetch(string $url): string
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT        => self::TIMEOUT,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
            CURLOPT_HTTPHEADER     => ['Accept: text/html,application/xhtml+xml', 'Accept-Language: zh-CN,zh;q=0.9'],
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if (false === $body || $code < 200 || $code >= 400) {
            return '';
        }
        return (string) $body;
    }
}
