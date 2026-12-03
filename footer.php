<?php

/**---------------------------------------------
 * ビュー描画の起点
 * ---------------------------------------------
 * コーディング関連は views/layout/ の中身を編集してください。
 *
 * ■ ページごとに別のフッターを使いたい場合はここで分岐する
 *
 * 例）LP（スラッグ: lp）だけ footer-lp を使う場合:
 *
 *   if (is_page('lp')) {
 *     the_layout('footer-lp');
 *   } else {
 *     the_layout('footer');
 *   }
 *
 * 投稿タイプで分岐する場合は is_singular('news') 等を使う。
 * 使える条件分岐タグ: https://developer.wordpress.org/themes/basics/conditional-tags/
 */
the_layout('footer');
