<?php
/**
 * EliteWave360 · Colour mode cards (Appearance section of profile_settings.php).
 * Clicking a card applies and saves the mode (javascripts/ew-theme.js handles any [data-ew-set-theme]).
 * Preview colours mirror stylesheets/ew-tokens.css: page, rail, panel, card, border, text, primary, accent.
 */
$ew_mode_cards = array(
    'auto' => array(
        'label' => 'Automatic and light',
        'modes' => array(
            'system' => array('System', 'Follows your computer\'s light or dark setting', 'monitor'),
            'light'  => array('Elite Light', 'Today\'s look, for office use', 'sun'),
        ),
    ),
    'dark' => array(
        'label' => 'Dark modes',
        'modes' => array(
            'navy-night' => array('Navy Night', 'Navy surfaces that match the menu', 'moon'),
            'graphite'   => array('Graphite', 'Neutral greys, no blue tint', 'moon'),
            'midnight'   => array('Midnight', 'True black for TV walls and night shifts', 'moon'),
            'dusk'       => array('Dusk', 'Softer slate, less glare', 'moon'),
            'contrast'   => array('High Contrast', 'Strongest contrast and borders', 'eye'),
        ),
    ),
);
$ew_mode_prev = array(
    'light'      => array('#F1F3F7', '#DDE7F0', '#FAFCFE', '#FFFFFF', '#D8DDE5', '#1A2332', '#06416F', '#DD111E'),
    'navy-night' => array('#0B1220', '#0A1628', '#0E1829', '#121C2E', '#2A3A52', '#E8EEF6', '#7EC8E8', '#D42A35'),
    'graphite'   => array('#121314', '#161718', '#191A1C', '#1B1C1E', '#34363A', '#ECEDEE', '#8FB8DE', '#CC2E38'),
    'midnight'   => array('#000000', '#000000', '#05070A', '#0B0D10', '#222832', '#F2F5F9', '#6CC4F0', '#E5232F'),
    'dusk'       => array('#1E2533', '#1A2130', '#212938', '#262E3E', '#3A4559', '#E2E7EF', '#8EC5E0', '#D63A44'),
    'contrast'   => array('#000000', '#000000', '#000000', '#0A0A0A', '#8A8A8A', '#FFFFFF', '#7FD4FF', '#FF5A64'),
);
$ew_mode_icons = array(
    'monitor' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4" width="20" height="13" rx="2"/><path d="M8 21h8M12 17v4"/></svg>',
    'sun'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>',
    'moon'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>',
    'eye'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>',
);
if (!function_exists('ew_mode_preview_html')) {
    function ew_mode_preview_html($c)
    {
        return '<span class="pv-rail" style="background:' . $c[1] . '"></span>'
            . '<span class="pv-panel" style="background:' . $c[2] . ';border-right:1px solid ' . $c[4] . '"></span>'
            . '<span class="pv-main" style="background:' . $c[0] . '">'
            . '<span class="pv-line" style="background:' . $c[5] . ';width:55%"></span>'
            . '<span class="pv-card" style="background:' . $c[3] . ';border-color:' . $c[4] . '"></span>'
            . '<span class="pv-btns"><i style="background:' . $c[6] . '"></i><i style="background:' . $c[7] . ';width:10px"></i></span>'
            . '</span>';
    }
}
?>
<?php foreach ($ew_mode_cards as $ew_grp): ?>
  <div class="ew-mode-group">
    <p class="ew-mode-label"><?php echo htmlspecialchars($ew_grp['label']); ?></p>
    <div class="ew-mode-grid" role="radiogroup" aria-label="<?php echo htmlspecialchars($ew_grp['label']); ?>" data-ew-theme-group="1">
      <?php foreach ($ew_grp['modes'] as $ew_mid => $ew_m): ?>
        <button type="button" class="ew-mode-card" role="radio" aria-checked="false" data-ew-set-theme="<?php echo $ew_mid; ?>">
          <span class="ew-mode-tick" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5 9-10"/></svg></span>
          <?php if ($ew_mid === 'system'): ?>
            <span class="ew-mode-prev is-system" aria-hidden="true"><?php echo ew_mode_preview_html($ew_mode_prev['light']); ?><span class="pv-half" style="display:grid;grid-template-columns:28% 1fr"><?php
              $d = $ew_mode_prev['navy-night'];
              echo '<span style="background:' . $d[2] . '"></span><span class="pv-main" style="background:' . $d[0] . '"><span class="pv-line" style="background:' . $d[5] . ';width:55%"></span><span class="pv-card" style="background:' . $d[3] . ';border-color:' . $d[4] . '"></span><span class="pv-btns"><i style="background:' . $d[6] . '"></i><i style="background:' . $d[7] . ';width:10px"></i></span></span>';
            ?></span></span>
          <?php else: ?>
            <span class="ew-mode-prev" aria-hidden="true"><?php echo ew_mode_preview_html($ew_mode_prev[$ew_mid]); ?></span>
          <?php endif; ?>
          <span class="ew-mode-name"><?php echo $ew_mode_icons[$ew_m[2]]; ?><?php echo htmlspecialchars($ew_m[0]); ?></span>
          <span class="ew-mode-hint"><?php echo htmlspecialchars($ew_m[1]); ?></span>
        </button>
      <?php endforeach; ?>
    </div>
  </div>
<?php endforeach; ?>
<p class="ew-mode-foot" id="ewThemeLive" aria-live="polite">Saved on this browser. Printing and PDFs always use Elite Light.</p>
