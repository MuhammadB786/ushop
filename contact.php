<?php
/**
 * contact.php
 * Contact page: store hours, a message form (saved to contact_messages and
 * read by staff in admin.php), and the shipping / returns FAQ.
 */
require 'config.php';

$topics = ['Order question', 'Returns', 'Textbooks', 'Something else'];
$form   = ['name' => '', 'email' => '', 'topic' => $topics[0], 'message' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    foreach ($form as $k => $v) $form[$k] = trim($_POST[$k] ?? '');
    if (mb_strlen($form['name']) < 2)                      $errors['name'] = 'Enter your name.';
    if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors['email'] = 'Enter a valid email so we can reply.';
    if (!in_array($form['topic'], $topics, true))           $form['topic'] = 'Something else';
    if (mb_strlen($form['message']) < 10)                   $errors['message'] = 'Write at least a sentence so we know how to help.';

    if (!$errors) {
        $pdo->prepare('INSERT INTO contact_messages (name, email, topic, message) VALUES (?, ?, ?, ?)')
            ->execute([$form['name'], $form['email'], $form['topic'], mb_substr($form['message'], 0, 2000)]);
        flash('Message sent. We reply within one business day.');
        redirect('contact.php');
    }
}

$faq = [
    ['How long does delivery take?', 'Delivery takes two business days and is free on orders over $35. Pickup at the store is free and usually ready the same day.'],
    ['What is the return policy?', 'Return unopened items within 30 days with your order number for a full refund. Textbook rentals are due back within four months.'],
    ['How do I pay?', 'This is a demo store for a class project, so checkout saves your order without charging a card.'],
    ['Where is pickup?', 'At the store, 214 Market Street. Monday to Friday 9 AM to 7 PM, Saturday 11 AM to 4 PM.'],
];

$title = 'Contact'; $active = 'contact';
include 'includes/header.php';
?>

<section class="page-head">
  <div class="container-xl">
    <h1 class="page-title">Talk to the store</h1>
    <p class="page-sub">We answer every message within one business day. For quick answers, try the chat in the corner.</p>
  </div>
</section>

<section class="section pt-0">
  <div class="container-xl">
    <div class="row g-5">
      <div class="col-lg-7">
        <form class="panel contact-form" method="post" action="contact.php" novalidate>
          <?= csrfField() ?>
          <div class="row g-3">
            <div class="col-sm-6 field">
              <label for="name">Name</label>
              <input id="name" name="name" autocomplete="name" value="<?= e($form['name']) ?>" required>
              <?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?>
            </div>
            <div class="col-sm-6 field">
              <label for="email">Email</label>
              <input id="email" name="email" type="email" autocomplete="email" value="<?= e($form['email']) ?>" required>
              <?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?>
            </div>
            <div class="col-12 field">
              <label for="topic">Topic</label>
              <select id="topic" name="topic">
                <?php foreach ($topics as $t): ?><option <?= $form['topic'] === $t ? 'selected' : '' ?>><?= e($t) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-12 field">
              <label for="message">Message</label>
              <textarea id="message" name="message" rows="6" required><?= e($form['message']) ?></textarea>
              <?php if (isset($errors['message'])): ?><p class="field-error"><?= e($errors['message']) ?></p><?php endif; ?>
            </div>
          </div>
          <button class="btn-primary-u" type="submit">Send message</button>
        </form>
      </div>
      <div class="col-lg-5">
        <aside class="visit">
          <h2 class="section-title">Visit the store</h2>
          <p><?= e(STORE_ROOM) ?></p>
          <dl class="hours">
            <div><dt>Monday to Friday</dt><dd>9 AM to 7 PM</dd></div>
            <div><dt>Saturday</dt><dd>11 AM to 4 PM</dd></div>
            <div><dt>Sunday</dt><dd>Closed</dd></div>
          </dl>
          <p>store@ushop.example</p>
        </aside>
      </div>
    </div>
  </div>
</section>

<section class="section" id="faq">
  <div class="container-xl">
    <h2 class="section-title">Common questions</h2>
    <div class="faq">
      <?php foreach ($faq as [$q, $a]): ?>
        <details>
          <summary><?= e($q) ?></summary>
          <p><?= e($a) ?></p>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php include 'includes/footer.php'; ?>
