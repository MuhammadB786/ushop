<?php
/**
 * includes/footer.php
 * Shared footer (hours, address, mini map), the help chat widget, and scripts.
 */
?>
</main>

<footer class="site-footer">
  <div class="container-fluid gutter">
    <div class="footer-grid">
      <div class="footer-brand">
        <p class="footer-big">uShop<br>Goods &amp;<br>Essentials</p>
        <p class="footer-joke">Everything here is something we would buy ourselves.</p>
      </div>

      <div>
        <h2 class="footer-heading">Find us</h2>
        <address class="footer-text"><?= e(STORE_ROOM) ?><br>Corner of Market and 2nd<br>Street parking out front.</address>
        <svg class="mini-map" viewBox="0 0 220 130" role="img" aria-label="Map: the store is on the corner of Market Street and 2nd Street">
          <path d="M0 92 H220 M118 0 V130" stroke="currentColor" stroke-opacity=".25" stroke-width="10"/>
          <rect x="20" y="18" width="70" height="52" fill="none" stroke="currentColor" stroke-opacity=".4"/>
          <text x="55" y="48" text-anchor="middle" font-size="9" fill="currentColor" fill-opacity=".6" font-family="IBM Plex Mono, monospace">PARK</text>
          <rect x="140" y="14" width="64" height="62" fill="#C8102E"/>
          <text x="172" y="42" text-anchor="middle" font-size="9" fill="#F3F2EE" font-family="IBM Plex Mono, monospace">USHOP</text>
          <text x="172" y="56" text-anchor="middle" font-size="8" fill="#F3F2EE" font-family="IBM Plex Mono, monospace">214 MARKET</text>
          <circle cx="62" cy="110" r="12" fill="none" stroke="currentColor" stroke-opacity=".4"/>
          <text x="62" y="113" text-anchor="middle" font-size="7" fill="currentColor" fill-opacity=".6" font-family="IBM Plex Mono, monospace">CAFE</text>
        </svg>
      </div>

      <div>
        <h2 class="footer-heading">Hours</h2>
        <dl class="footer-hours">
          <div><dt>Mon to Fri</dt><dd>9 to 7</dd></div>
          <div><dt>Saturday</dt><dd>11 to 4</dd></div>
          <div><dt>Sunday</dt><dd>Closed</dd></div>
                  </dl>
      </div>

      <div>
        <h2 class="footer-heading">Store</h2>
        <ul class="footer-links">
          <li><a href="shop.php">The collection</a></li>
          <li><a href="shop.php?side=essentials">Essentials</a></li>
          <li><a href="contact.php#faq">Shipping and returns</a></li>
          <li><a href="contact.php">Contact the store</a></li>
          <li><a href="admin.php">Staff sign in</a></li>
        </ul>
      </div>
    </div>

    <div class="footer-base">
      <span>&copy; <?= date('Y') ?> <?= e(STORE_NAME) ?>. Designed and built by Muhammad Baig.</span>
      <span>Demo store: no real payments. Crest and name are placeholders.</span>
    </div>
  </div>
</footer>

<!-- Help chat: the button shrinks to an icon once you scroll; answers come from chatbot.php -->
<div class="chat" data-chat>
  <button class="chat-toggle" type="button" aria-expanded="false" aria-controls="chatPanel" aria-label="Ask the store" data-chat-toggle>
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 5h16v11H9l-5 4V5Z"/></svg>
    <span class="chat-label">Ask the store</span>
  </button>
  <section class="chat-panel" id="chatPanel" aria-label="Store help chat" hidden>
    <header class="chat-head">
      <div>
        <strong>Ask the store</strong>
        <span>Orders, shipping, returns, hours, products</span>
      </div>
      <button type="button" class="chat-close" aria-label="Close chat" data-chat-toggle>&times;</button>
    </header>
    <div class="chat-log" data-chat-log aria-live="polite">
      <p class="msg bot">Hi, this is the store desk. Ask about shipping, returns, hours or payment. Name a product, like "crewneck", or check an order with "order 3".</p>
    </div>
    <div class="chat-suggest" data-chat-suggest>
      <button type="button">How long is shipping?</button>
      <button type="button">Return policy</button>
      <button type="button">Do you have hoodies?</button>
      <button type="button">Store hours</button>
    </div>
    <form class="chat-form" data-chat-form>
      <label class="visually-hidden" for="chatInput">Your question</label>
      <input id="chatInput" type="text" autocomplete="off" placeholder="Type a question" maxlength="200">
      <button type="submit">Send</button>
    </form>
  </section>
</div>

<script src="vendor/bootstrap.bundle.min.js"></script>
<script src="js/chatbot.js"></script>
<script src="js/app.js"></script>
</body>
</html>
