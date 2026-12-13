<?php

namespace App\Protocols;

use App\Utils\Helper;
use Symfony\Component\Yaml\Yaml;

/**
 * Dedicated Mihomo (Clash Meta) protocol handler for Elegant App client.
 *
 * - Matched by `?flag=metaapp` (placed in `app/Protocols/MetaApp.php` so V2Board's
 *   reverse-glob scan matches `metaapp` before `ClashMeta`'s `meta`).
 * - Supports 100% of modern wyx2685/v2board protocols (SS, VMess, VLESS/Reality,
 *   Trojan, TUIC, AnyTLS, Hysteria, Hysteria2, v2node, TLS cert fingerprint).
 * - Loads `/resources/rules/custom.app.clash.yaml` first, falling back to
 *   `/resources/rules/app.clash.yaml`, keeping third-party Clash Verge/Meta
 *   clients on `custom.clash.yaml` completely unaffected.
 */
class MetaApp
{
    public $flag = 'metaapp';
    private $servers;
    private $user;

    public function __construct($user, $servers)
    {
        $this->user = $user;
        $this->servers = $servers;
    }

    public function handle()
    {
        $servers = $this->servers;
        $user = $this->user;
        $appName = config('v2board.app_name', 'V2Board');
        header("subscription-userinfo: upload={$user['u']}; download={$user['d']}; total={$user['transfer_enable']}; expire={$user['expired_at']}");
        header('profile-update-interval: 24');
        header("content-disposition:attachment;filename*=UTF-8''" . rawurlencode($appName));

        $customAppConfig = base_path() . '/resources/rules/custom.app.clash.yaml';
        $appConfig = base_path() . '/resources/rules/app.clash.yaml';
        $fallbackConfig = base_path() . '/resources/rules/default.clash.yaml';

        if (\File::exists($customAppConfig)) {
            $config = Yaml::parseFile($customAppConfig);
        } elseif (\File::exists($appConfig)) {
            $config = Yaml::parseFile($appConfig);
        } else {
            $config = Yaml::parseFile($fallbackConfig);
        }

        $proxy = [];
        $proxies = [];

        foreach ($servers as $item) {
            if (($item['type'] ?? null) === 'v2node' && isset($item['protocol'])) {
                $item['type'] = $item['protocol'];
            }
            switch ($item['type']) {
                case 'shadowsocks':
                    $proxyConfig = ClashMeta::buildShadowsocks($user['uuid'], $item);
                    break;
                case 'vmess':
                    $proxyConfig = ClashMeta::buildVmess($user['uuid'], $item);
                    break;
                case 'vless':
                    $proxyConfig = ClashMeta::buildVless($user['uuid'], $item);
                    break;
                case 'trojan':
                    $proxyConfig = ClashMeta::buildTrojan($user['uuid'], $item);
                    break;
                case 'tuic':
                    $proxyConfig = ClashMeta::buildTuic($user['uuid'], $item);
                    break;
                case 'anytls':
                    $proxyConfig = ClashMeta::buildAnyTLS($user['uuid'], $item);
                    break;
                case 'hysteria':
                    $proxyConfig = ClashMeta::buildHysteria($user['uuid'], $item);
                    break;
                case 'hysteria2':
                    $proxyConfig = $this->buildHysteria2($user['uuid'], $item);
                    break;
                default:
                    continue 2;
            }
            $proxy[] = ClashMeta::withCertificateFingerprint($proxyConfig, $item);
            $proxies[] = $item['name'];
        }

        $config['proxies'] = array_merge($config['proxies'] ? $config['proxies'] : [], $proxy);
        foreach ($config['proxy-groups'] as $k => $v) {
            if (!is_array($config['proxy-groups'][$k]['proxies'])) {
                $config['proxy-groups'][$k]['proxies'] = [];
            }
            $isFilter = false;
            foreach ($config['proxy-groups'][$k]['proxies'] as $src) {
                foreach ($proxies as $dst) {
                    if (!$this->isRegex($src)) continue;
                    $isFilter = true;
                    $config['proxy-groups'][$k]['proxies'] = array_values(array_diff($config['proxy-groups'][$k]['proxies'], [$src]));
                    if ($this->isMatch($src, $dst)) {
                        array_push($config['proxy-groups'][$k]['proxies'], $dst);
                    }
                }
                if ($isFilter) continue;
            }
            if ($isFilter) continue;
            $config['proxy-groups'][$k]['proxies'] = array_merge($config['proxy-groups'][$k]['proxies'], $proxies);
        }
        $config['proxy-groups'] = array_filter($config['proxy-groups'], function ($group) {
            return $group['proxies'];
        });
        $config['proxy-groups'] = array_values($config['proxy-groups']);

        $yaml = Yaml::dump($config, 2, 4, Yaml::DUMP_EMPTY_ARRAY_AS_SEQUENCE);
        $yaml = str_replace('$app_name', config('v2board.app_name', 'V2Board'), $yaml);
        return $yaml;
    }

    private function buildHysteria2($password, $server)
    {
        $tlsSettings = $server['tls_settings'] ?? [];
        $array = [
            'name' => $server['name'],
            'type' => 'hysteria2',
            'server' => $server['host'],
            'password' => $password,
            'skip-cert-verify' => ($tlsSettings['allow_insecure'] ?? 0) == 1 ? true : false,
            'sni' => $tlsSettings['server_name'] ?? '',
            'udp' => true,
        ];
        $parts = explode(',', $server['port']);
        $firstPart = $parts[0];
        if (strpos($firstPart, '-') !== false) {
            $range = explode('-', $firstPart);
            $firstPort = $range[0];
        } else {
            $firstPort = $firstPart;
        }
        $array['port'] = (int)$firstPort;
        if (count($parts) !== 1 || strpos($parts[0], '-') !== false) {
            $array['ports'] = $server['port'];
            $array['mport'] = $server['port'];
        }
        if (isset($server['obfs'])) {
            $array['obfs'] = $server['obfs'];
            $array['obfs-password'] = $server['obfs_password'];
        }
        return $array;
    }

    private function isMatch($exp, $str)
    {
        return @preg_match($exp, $str);
    }

    private function isRegex($exp)
    {
        return @preg_match($exp, '') !== false;
    }
}
