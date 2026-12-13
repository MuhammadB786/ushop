/**
 * js/chatbot.js
 * Front end of the store help chat. Opens and closes the panel, sends the
 * question to chatbot.php with fetch(), and shows the answer (plus product
 * links when the bot finds matching products).
 */
(function () {
  var root = document.querySelector('[data-chat]');
  if (!root) return;

  var panel = root.querySelector('.chat-panel');
  var toggles = root.querySelectorAll('[data-chat-toggle]');
  var openBtn = root.querySelector('.chat-toggle');
  var log = root.querySelector('[data-chat-log]');
  var form = root.querySelector('[data-chat-form]');
  var input = form.querySelector('input');
  var suggest = root.querySelector('[data-chat-suggest]');

  /** Show or hide the chat panel. */
  function setOpen(open) {
    panel.hidden = !open;
    root.classList.toggle('is-open', open);
    openBtn.setAttribute('aria-expanded', String(open));
    if (open) input.focus(); else openBtn.focus();
  }
  toggles.forEach(function (b) {
    b.addEventListener('click', function () { setOpen(panel.hidden); });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && !panel.hidden) setOpen(false);
  });

  /** Add a message bubble to the log. */
  function addMessage(text, who) {
    var p = document.createElement('p');
    p.className = 'msg ' + who;
    p.textContent = text;
    log.appendChild(p);
    log.scrollTop = log.scrollHeight;
    return p;
  }

  /** Add product links returned by the bot. */
  function addProducts(products) {
    var ul = document.createElement('ul');
    ul.className = 'msg-products';
    products.forEach(function (p) {
      var li = document.createElement('li');
      var a = document.createElement('a');
      a.href = p.url;
      a.textContent = p.name;
      var s = document.createElement('span');
      s.textContent = p.price;
      li.appendChild(a); li.appendChild(s);
      ul.appendChild(li);
    });
    log.appendChild(ul);
    log.scrollTop = log.scrollHeight;
  }

  /** Send a question to chatbot.php and show the reply. */
  function ask(question) {
    question = question.trim();
    if (!question) return;
    addMessage(question, 'user');
    var typing = addMessage('Typing…', 'bot is-typing');
    var body = new URLSearchParams({ q: question });
    fetch('chatbot.php', { method: 'POST', body: body })
      .then(function (r) { return r.json(); })
      .then(function (data) {
        typing.remove();
        addMessage(data.reply, 'bot');
        if (data.products && data.products.length) addProducts(data.products);
      })
      .catch(function () {
        typing.remove();
        addMessage('The chat could not reach the store. Check your connection and try again.', 'bot');
      });
  }

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    ask(input.value);
    input.value = '';
  });
  suggest.addEventListener('click', function (e) {
    if (e.target.tagName === 'BUTTON') ask(e.target.textContent);
  });
})();
