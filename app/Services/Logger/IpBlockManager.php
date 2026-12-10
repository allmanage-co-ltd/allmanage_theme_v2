<?php

declare(strict_types=1);

namespace App\Services\Logger;

use App\Hooks\SetupSecurity;

/** 自動判定を集計し、IPブロック関連の変更をサイト単位で直列化する。 */
final class IpBlockManager
{
  private const OPTIONS = [
    'blocked' => 'allmanage_blocked_ips',
    'released' => 'allmanage_ip_released_at',
    'last_run' => 'allmanage_auto_block_last_run',
    'result' => 'allmanage_auto_block_last_result',
    'history' => 'allmanage_ip_block_history',
    'whitelist' => 'allmanage_ip_whitelist',
  ];
  private const HISTORY_LIMIT = 1000;

  /** 保存形式を読み込み、旧データと履歴のないブロックに対応する。 */
  public static function snapshot(): array
  {
    global $wpdb;
    $keys = array_values(self::OPTIONS);
    $sql = 'SELECT option_name, option_value FROM ' . $wpdb->options
      . ' WHERE option_name IN (' . implode(',', array_fill(0, count($keys), '%s')) . ')';
    $rows = $wpdb->get_results($wpdb->prepare($sql, ...$keys), OBJECT_K);
    if (!is_array($rows) || $wpdb->last_error !== '') {
      throw new \RuntimeException('IPブロック設定を読み込めませんでした');
    }

    $state = [];
    foreach (self::OPTIONS as $key => $option) {
      $value = isset($rows[$option]) ? maybe_unserialize($rows[$option]->option_value) : null;
      $state[$key] = $key === 'last_run' ? (int) $value : (is_array($value) ? $value : []);
    }
    $state['history'] += ['events' => [], 'sources' => [], 'releases' => []];
    foreach ($state['released'] as $ip => $time) {
      $state['history']['releases'][$ip] ??= ['time' => (int) $time, 'user' => 0];
    }
    return $state;
  }

  /** 期間内の高リスク検知を有効件数と解除による除外件数に分ける。 */
  public static function evaluate(array $state): array
  {
    $period = AccessLogReader::resolvePeriod(SetupSecurity::AUTO_BLOCK_PERIOD);
    $counts = $excluded = $candidates = [];
    $targeted = [];
    $utc = new \DateTimeZone('UTC');
    foreach (AccessLogReader::suspiciousEntries($period['date_from'], $period['date_to']) as $entry) {
      $ip = $entry['ip'];
      if ($ip === '' || $entry['level'] !== 'high') {
        continue;
      }
      $targeted[$ip] = true;
      if (isset($state['released'][$ip])) {
        $detected = date_create_immutable($entry['datetime'], $utc);
        if ($detected === false) {
          continue;
        }
        if ($detected->getTimestamp() <= $state['released'][$ip]) {
          $excluded[$ip] = ($excluded[$ip] ?? 0) + 1;
          continue;
        }
      }
      $counts[$ip] = ($counts[$ip] ?? 0) + 1;
    }

    $blocked = array_fill_keys($state['blocked'], true);
    $whitelist_excluded = 0;
    foreach ($counts as $ip => $count) {
      if ($count < SetupSecurity::AUTO_BLOCK_THRESHOLD || isset($blocked[$ip])) {
        continue;
      }
      if (isset($state['whitelist'][$ip])) {
        $whitelist_excluded++;
      } else {
        $candidates[] = $ip;
      }
    }
    return compact('period', 'counts', 'excluded', 'candidates', 'whitelist_excluded') + ['targeted' => count($targeted)];
  }

  /** 画面用の現在状態を優先順位に従って返す。 */
  public static function status(string $ip, array $state, int $count): string
  {
    if (in_array($ip, $state['blocked'], true)) {
      return match ($state['history']['sources'][$ip] ?? '') {
        'auto' => '自動ブロック中',
        'manual' => '手動ブロック中',
        default => 'ブロック中',
      };
    }
    if (isset($state['whitelist'][$ip])) {
      return 'ホワイトリスト登録済み';
    }
    if ($count >= SetupSecurity::AUTO_BLOCK_THRESHOLD) {
      return 'ブロック待機中';
    }
    return isset($state['released'][$ip]) ? '手動解除済み' : '未ブロック';
  }

  /** Cronと管理画面からの自動実行を共通化する。 */
  public static function run(string $source, int $user = 0): array
  {
    return self::locked(static function () use ($source, $user): array {
      $time = time();
      $state = self::snapshot();
      $result = ['time' => $time, 'source' => $source, 'status' => 'failed', 'targeted' => 0,
        'candidates' => 0, 'blocked' => 0, 'whitelist_excluded' => 0, 'message' => '自動ブロックを完了できませんでした'];
      try {
        $data = self::evaluate($state);
        $result['targeted'] = $data['targeted'];
        $result['candidates'] = count($data['candidates']);
        $result['whitelist_excluded'] = $data['whitelist_excluded'];
        foreach ($data['candidates'] as $ip) {
          $state['blocked'][] = $ip;
          $state['history']['sources'][$ip] = 'auto';
          self::record($state, $ip, 'auto_block', $source, $user, $time);
        }
        $success = array_replace($result, ['status' => 'success', 'blocked' => count($data['candidates']), 'message' => '']);
        $changes = ['last_run' => time(), 'result' => $success];
        if ($data['candidates']) {
          $changes += ['blocked' => $state['blocked'], 'history' => $state['history']];
        }
        self::save($changes);
        return $success;
      } catch (\Throwable $e) {
        // 同じSQL文で保存するため、失敗時の新規登録件数は0件となる。
        self::save(['result' => $result]);
        return $result;
      }
    });
  }

  /** 変更がある場合だけ手動操作と履歴を一緒に保存する。 */
  public static function change(string $action, string $ip, int $user): array
  {
    return self::locked(static function () use ($action, $ip, $user): array {
      $state = self::snapshot();
      $time = time();
      $blocked = in_array($ip, $state['blocked'], true);
      switch ($action) {
        case 'block':
          if ($blocked) return $state['blocked'];
          $state['blocked'][] = $ip;
          $state['history']['sources'][$ip] = 'manual';
          break;
        case 'unblock':
          if (!$blocked) return $state['blocked'];
          $state['blocked'] = array_values(array_filter($state['blocked'], static fn ($item) => $item !== $ip));
          $state['released'][$ip] = $time;
          $state['history']['releases'][$ip] = compact('time', 'user');
          unset($state['history']['sources'][$ip]);
          break;
        case 'reset_release':
          if (!isset($state['released'][$ip])) return $state['blocked'];
          unset($state['released'][$ip]);
          break;
        case 'allow':
          if (isset($state['whitelist'][$ip])) return $state['blocked'];
          $state['whitelist'][$ip] = compact('time', 'user');
          break;
        case 'disallow':
          if (!isset($state['whitelist'][$ip])) return $state['blocked'];
          unset($state['whitelist'][$ip]);
          break;
        default:
          throw new \InvalidArgumentException('不明な操作です');
      }
      self::record($state, $ip, $action, 'admin', $user, $time);
      self::save(array_intersect_key($state, array_flip(['blocked', 'released', 'history', 'whitelist'])));
      return $state['blocked'];
    });
  }

  /** 最新1000件の操作と、現在状態に必要な索引を分けて保持する。 */
  private static function record(array &$state, string $ip, string $action, string $source, int $user, int $time): void
  {
    $state['history']['events'][] = compact('ip', 'action', 'source', 'user', 'time');
    $state['history']['events'] = array_slice($state['history']['events'], -self::HISTORY_LIMIT);
  }

  /** DBの接続単位ロックでCronと管理操作を直列化する。 */
  private static function locked(callable $callback): array
  {
    global $wpdb;
    $key = 'allmanage-ip-' . md5(DB_NAME . ':' . $wpdb->options);
    if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, %d)', $key, 3)) !== '1') {
      throw new \RuntimeException('別の処理が実行中です。しばらくしてから再実行してください');
    }
    try {
      return $callback();
    } finally {
      $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $key));
    }
  }

  /** 複数のoptionを一つのSQL文で更新し、更新後にWordPressのキャッシュを無効化する。 */
  private static function save(array $changes): void
  {
    global $wpdb;
    $rows = [];
    foreach ($changes as $key => $value) {
      $rows[] = $wpdb->prepare('(%s, %s, %s)', self::OPTIONS[$key], maybe_serialize($value), 'no');
    }
    $sql = 'INSERT INTO ' . $wpdb->options . ' (option_name, option_value, autoload) VALUES '
      . implode(',', $rows) . ' ON DUPLICATE KEY UPDATE option_value = VALUES(option_value), autoload = VALUES(autoload)';
    if ($wpdb->query($sql) === false) {
      throw new \RuntimeException('IPブロック設定を保存できませんでした');
    }
    wp_cache_delete('alloptions', 'options');
    wp_cache_delete('notoptions', 'options');
    foreach (array_keys($changes) as $key) {
      wp_cache_delete(self::OPTIONS[$key], 'options');
    }
  }
}
