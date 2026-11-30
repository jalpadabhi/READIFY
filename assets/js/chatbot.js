/**
 * Readify AI Chatbot — Frontend Module
 * =====================================
 * This file is available as an external JS module.
 * The chatbot UI and logic are currently loaded inline in includes/header.php
 * for seamless integration with PHP session data (user_id injection).
 *
 * If you need to use the chatbot on a standalone page outside of header.php,
 * include this file and call initReadifyChatbot(userId, apiEndpoint).
 */

(function () {
  'use strict';

  /**
   * Initialize chatbot on a standalone page (outside header.php)
   * @param {number} userId - The logged-in user's ID (0 if not logged in)
   * @param {string} apiEndpoint - PHP bridge URL (default: '../includes/chatbot_api.php')
   */
  window.initReadifyChatbot = function (userId, apiEndpoint) {
    const USER_ID = userId || 0;
    const API_URL = apiEndpoint || '../includes/chatbot_api.php';

    const cbBtn = document.getElementById('chatbotBtn');
    const cbWindow = document.getElementById('chatbotWindow');
    const cbClose = document.getElementById('cbClose');
    const cbInput = document.getElementById('cbInput');
    const cbSend = document.getElementById('cbSend');
    const cbMessages = document.getElementById('cbMessages');

    if (!cbBtn || !cbWindow || !cbInput || !cbSend || !cbMessages) {
      console.warn('[Readify Chatbot] Chat UI elements not found on this page.');
      return;
    }

    // Toggle chatbot window
    cbBtn.addEventListener('click', function () {
      cbWindow.classList.toggle('open');
      if (cbWindow.classList.contains('open')) cbInput.focus();
    });

    if (cbClose) {
      cbClose.addEventListener('click', function () {
        cbWindow.classList.remove('open');
      });
    }

    // Quick action buttons
    window.sendQuick = function (msg) {
      cbInput.value = msg;
      sendMessage();
    };

    // Send on click or Enter
    cbSend.addEventListener('click', sendMessage);
    cbInput.addEventListener('keydown', function (e) {
      if (e.key === 'Enter') sendMessage();
    });

    function sendMessage() {
      var msg = cbInput.value.trim();
      if (!msg) return;

      addMsg(msg, 'user');
      cbInput.value = '';

      // Show typing indicator
      var typing = document.createElement('div');
      typing.className = 'cb-msg bot';
      typing.id = 'cbTyping';
      typing.innerHTML =
        '<div class="cb-bubble"><div class="typing-dots"><span></span><span></span><span></span></div></div>';
      cbMessages.appendChild(typing);
      cbMessages.scrollTop = cbMessages.scrollHeight;

      // Send to PHP bridge
      fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'message=' + encodeURIComponent(msg) + '&user_id=' + USER_ID,
      })
        .then(function (r) {
          return r.json();
        })
        .then(function (data) {
          var t = document.getElementById('cbTyping');
          if (t) t.remove();
          addMsg(data.reply, 'bot');
        })
        .catch(function () {
          var t = document.getElementById('cbTyping');
          if (t) t.remove();
          addMsg('Sorry, something went wrong. Please try again.', 'bot');
        });
    }

    function addMsg(text, sender) {
      var div = document.createElement('div');
      div.className = 'cb-msg ' + sender;
      div.innerHTML =
        '<div class="cb-bubble">' +
        text
          .replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>')
          .replace(/\n/g, '<br>') +
        '</div>';
      cbMessages.appendChild(div);
      cbMessages.scrollTop = cbMessages.scrollHeight;
    }
  };
})();
