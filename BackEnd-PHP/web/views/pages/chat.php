<div class="page-head"><div><h1>Group chat</h1><p>Talk with other BGL members. Be respectful.</p></div></div>
<div class="card chat" id="chat" data-me="<?= e(user()['customerId'] ?? '') ?>">
  <div class="chat-log" id="chatLog" aria-live="polite"></div>
  <form class="chat-form" id="chatForm" autocomplete="off">
    <input type="text" id="chatInput" placeholder="Write a message…" maxlength="2000" required>
    <button class="btn" type="submit">Send</button>
  </form>
</div>
