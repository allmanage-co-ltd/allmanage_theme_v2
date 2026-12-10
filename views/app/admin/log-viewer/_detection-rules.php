<?php
/** 有効な検出ルールを、リスク・項目名・検査対象ごとに集約して表示する。 */
$levels = ['high' => '高リスク', 'medium' => '中リスク', 'low' => '低リスク'];
$fields = ['uri' => 'URI全体', 'path' => 'パス', 'query' => 'クエリ文字列', 'ua' => 'User-Agent'];
$rules = [];
foreach ($suspicious_rules as $rule) {
    $level = $rule['level'] ?? '';
    $label = $rule['label'] ?? '';
    $field = $rule['field'] ?? 'uri';
    if (isset($levels[$level], $fields[$field]) && $label !== '') {
        $rules[$level][$label][$field] = $fields[$field];
    }
}
?>
<section class="lv-card sus-reference" aria-labelledby="sus-rules-heading">
  <h3 id="sus-rules-heading">検出項目一覧</h3>
  <p>各項目でどのようなアクセスを検出するかと、検査するリクエストの部位を表示する。</p>
  <?php if (!$rules) : ?>
    <p>設定されている検出項目はありません。</p>
  <?php else : ?>
    <div class="sus-rule-table">
      <table class="lv-table">
        <thead><tr>
          <th scope="col">検出項目</th>
          <th scope="col">リスク</th>
          <th scope="col">検査対象</th>
        </tr></thead>
        <tbody>
          <?php foreach ($levels as $level => $name) : ?>
            <?php foreach ($rules[$level] ?? [] as $label => $targets) : ?>
              <tr>
                <td>
                  <strong><?= esc_html($label) ?></strong>
                  <?php foreach (array_keys($rule_descriptions[$label] ?? []) as $description) : ?>
                    <span class="sus-rule-description"><?= esc_html($description) ?></span>
                  <?php endforeach; ?>
                </td>
                <td><span class="lv-badge-<?= esc_attr($level) ?>"><?= esc_html($name) ?></span></td>
                <td><?= esc_html(implode('、', $targets)) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
