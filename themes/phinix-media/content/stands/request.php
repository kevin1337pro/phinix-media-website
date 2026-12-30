<?php if ( ! defined( 'ABSPATH' ) ) { exit; } ?>
<dialog id="request" aria-labelledby="reqtitle">
<div class="dhead"><div class="step" id="step">Schritt 1 von 2</div>
<button class="round" aria-label="Anfrage schließen" data-dismiss><svg class="icon i-close" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 5 14 14m0-14L5 19"/></svg></button></div>
<h2 id="reqtitle">Deine Anfrage<span>.</span></h2>
<form id="config">
<div id="first">
<label for="model">Produkt und Design</label><div class="select"><select id="model" name="model">
<option value="karte">Card · NFC-Karte · 49 €</option>
<?php foreach ( array( 1, 2 ) as $tier ) :
    $plan = $catalog['plans'][ $tier ];
    $options = array_filter( $catalog['models'], static function ( $entry ) use ( $tier ) { return $entry['tier'] === $tier; } );
    usort( $options, static function ( $a, $b ) { return strnatcasecmp( $a['name'], $b['name'] ); } );
    ?>
    <optgroup label="<?php echo esc_attr( $plan['name'] ); ?>">
        <option value="<?php echo esc_attr( $plan['sample'] ); ?>"><?php echo 1 === $tier ? 'Premium 3D · Modell offen' : 'Unikat · Eigene Idee'; ?> · <?php echo (int) $plan['price']; ?> €</option>
        <?php foreach ( $options as $entry ) : ?>
            <option value="<?php echo esc_attr( $entry['id'] ); ?>"><?php echo esc_html( $entry['name'] ); ?> · <?php echo (int) $entry['price']; ?> €</option>
        <?php endforeach; ?>
    </optgroup>
<?php endforeach; ?></select><svg class="icon i-down" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 9 7 7 7-7"/></svg></div>
<div id="print-choice" hidden><label for="print">Ausführung der Karte</label><div class="select"><select id="print" name="print"><option>Plattformmotiv mit QR-Code</option><option>Eigenes Logo mit QR-Code</option><option>Blanko ohne Aufdruck</option></select><svg class="icon i-down" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 9 7 7 7-7"/></svg></div></div>
<div id="choice" hidden><label for="variant">Papageienmotiv</label><div class="select"><select id="variant"><option>Graupapagei</option><option>Graupapagei mit QR-Code</option><option>Einfarbig mit QR-Code</option><option>Ara mit QR-Code</option></select><svg class="icon i-down" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 9 7 7 7-7"/></svg></div></div>
<div class="split"><div><label for="amount">Stückzahl</label><div class="counter"><button type="button" data-count="-1" aria-label="Weniger"><svg class="icon i-minus" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16"/></svg></button><input id="amount" name="amount" type="number" min="1" max="999" step="1" value="1" required inputmode="numeric"><button type="button" data-count="1" aria-label="Mehr"><svg class="icon i-plus" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16M12 4v16"/></svg></button></div></div>
<div><label for="target">NFC-Ziel</label><div class="select"><select id="target" name="target"><option>Google-Bewertung</option><option>Tripadvisor</option><option>Instagram</option><option>Facebook</option><option>Eigene Website</option><option>Mehrere Ziele</option></select><svg class="icon i-down" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 9 7 7 7-7"/></svg></div></div></div>
<label for="company">Unternehmen <small>optional</small></label><input id="company" maxlength="70" autocomplete="organization" placeholder="Dein Firmenname">
<div id="logo-tools"></div><label for="note">Wünsche <small>optional</small></label><textarea rows="2" id="note" maxlength="280" placeholder="Farben, Bewertungslink, Standorte oder eigene Ideen …"></textarea>
<label class="addon"><input type="checkbox" id="audit"><span>Google-Profil-Check · +79 € <small>Optional für einen Standort. Wir prüfen Kontaktdaten, Zeiten und Fotos und geben dir drei Empfehlungen.</small></span></label>
<div class="sum"><img id="mini" alt="" width="58" height="58" hidden><div aria-live="polite"><small id="sumdesc"></small><b id="total"></b></div></div>
<p class="fine" id="qnote"></p>
<button type="submit" class="btn hot full">Kontaktweg wählen</button></div>
<div id="second" hidden><button type="button" class="text-btn" id="edit">Auswahl bearbeiten</button>
<pre id="message"></pre>
<p>Öffne deine Anfrage in der gewünschten App. Dort kannst du sie ergänzen und selbst absenden.</p>
<div id="logo-send"></div>
<div class="outlinks"><a id="whatsapp" class="btn green" target="_blank" rel="noopener noreferrer"><svg class="icon i-wa" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21.5 11.6a9.4 9.4 0 0 1-13.6 8.6l-6 1.6 1.7-5.7a9.4 9.4 0 1 1 17.9-4.5Z"/><path fill="currentColor" stroke="none" d="M8.2 6.7c.5 0 .7.1.9.5l1 2.3c.1.3.1.5-.1.8l-.9 1s1 2.4 3.8 3.3l1-1.3c.2-.3.4-.3.7-.2l2.4 1.1c.3.2.3.5.2 1-.2 1.5-1.5 2.2-3 2-3.1-.6-7.8-4.4-7.8-8 0-1.4 1-2.5 1.8-2.5Z"/></svg>WhatsApp öffnen</a><a id="email" class="btn dark"><svg class="icon i-mail" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="4.5" width="20" height="15" rx="2"/><path d="m3 6 9 7 9-7"/></svg>E-Mail öffnen</a></div>
<button type="button" id="copy" class="text-btn"><svg class="icon i-copy" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8" y="8" width="12" height="13" rx="2"/><path d="M16 5V3H4v13h1"/></svg><span>Text kopieren</span></button>
<p class="fine">Alternativ an <a href="mailto:kontakt@phinix.media">kontakt@phinix.media</a> schreiben. Beim Öffnen von WhatsApp wird dein Entwurf an WhatsApp übergeben. <a target="_blank" rel="noopener" href="<?php echo esc_url( home_url( '/datenschutz/' ) ); ?>">Datenschutz</a></p>
</div></form></dialog>
