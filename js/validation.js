/* =====================================================================
 * SkillSwap - client-side validation (js/validation.js)
 * Course : Network and Web Programming (CNC111) - E-JUST
 * ---------------------------------------------------------------------
 * The same rules as the server (includes/functions.php), written once and
 * reused by every form on the site. Each check returns an empty string
 * when the value is fine, or a short message to show under the field.
 *
 * The browser is only the first check: the PHP pages and the AJAX
 * endpoints run the same tests again, because a client can be bypassed.
 * ===================================================================== */
(function (window) {
  'use strict';

  var LIMITS = {
    name: 60, major: 60, bio: 300, experience: 600,
    skill: 40, skills: 15, resources: 10, message: 300, url: 300, title: 80
  };

  var PATTERNS = {
    name: /^[\p{L}\p{M}][\p{L}\p{M}'.\- ]*$/u,
    email: /^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/,
    password: /^(?=.*[A-Za-z])(?=.*\d).{8,72}$/,
    skill: /^[\p{L}\p{N}][\p{L}\p{N} +#&.'\-\/()]*$/u,
    major: /^[\p{L}\p{M}\p{N}][\p{L}\p{M}\p{N}' .&,\-\/]*$/u,
    url: /^https?:\/\/[^\s<>"]+$/i
  };

  /** Count characters the way PHP's mb_strlen does (one emoji = one character). */
  function charCount(text) {
    return Array.from(text).length;
  }

  var Validation = {
    LIMITS: LIMITS,
    PATTERNS: PATTERNS,

    /* ---------------- Rules (empty string = valid) ---------------- */

    name: function (value) {
      var text = String(value || '').trim();
      if (text === '') return 'Please enter your full name.';
      if (charCount(text) < 2) return 'Your name needs at least 2 characters.';
      if (charCount(text) > LIMITS.name) return 'Your name can be at most ' + LIMITS.name + ' characters.';
      if (!PATTERNS.name.test(text)) return 'Use letters, spaces, apostrophes, dots and hyphens only.';
      return '';
    },

    email: function (value) {
      var text = String(value || '').trim();
      if (text === '') return 'Please enter your e-mail address.';
      if (charCount(text) > 120) return 'This e-mail address is too long.';
      if (!PATTERNS.email.test(text)) return 'Please enter a valid e-mail address, for example name@ejust.edu.eg';
      return '';
    },

    password: function (value) {
      var text = String(value || '');
      if (text.length < 8) return 'Password must be at least 8 characters.';
      if (text.length > 72) return 'Password must be at most 72 characters.';
      if (!PATTERNS.password.test(text)) return 'Password must contain letters and numbers.';
      return '';
    },

    confirm: function (value, password) {
      if (String(value || '') === '') return 'Please repeat your password.';
      return String(value) === String(password) ? '' : 'The two passwords do not match.';
    },

    major: function (value) {
      var text = String(value || '').trim();
      if (charCount(text) > LIMITS.major) return 'The major can be at most ' + LIMITS.major + ' characters.';
      if (text !== '' && !PATTERNS.major.test(text)) return 'Use letters, numbers, spaces, & , . - / only.';
      return '';
    },

    skill: function (value) {
      var text = String(value || '').trim();
      if (text === '') return 'Please type a skill first.';
      if (charCount(text) > LIMITS.skill) return 'A skill name can be at most ' + LIMITS.skill + ' characters.';
      if (!PATTERNS.skill.test(text)) return 'A skill name cannot contain symbols like < > @ = %';
      return '';
    },

    url: function (value) {
      var text = String(value || '').trim();
      if (text === '') return '';
      if (charCount(text) > LIMITS.url) return 'The link is too long (' + LIMITS.url + ' characters maximum).';
      if (!PATTERNS.url.test(text)) return 'The link must start with http:// or https://';
      return '';
    },

    resourceTitle: function (value) {
      var text = String(value || '').trim();
      if (text === '') return 'Please give the resource a title.';
      if (charCount(text) > LIMITS.title) return 'The title can be at most ' + LIMITS.title + ' characters.';
      return '';
    },

    message: function (value) {
      return charCount(String(value || '')) > LIMITS.message
        ? 'The message can be at most ' + LIMITS.message + ' characters.'
        : '';
    },

    /* ---------------- Showing the messages ---------------- */

    /** Print (or clear) the message under one field. */
    showFieldError: function (input, message) {
      if (!input) return;
      var holder = input.closest('.form-field') || input.parentNode;
      var box = holder ? holder.querySelector('.field-error') : null;

      if (!message) {
        if (box) box.remove();
        input.removeAttribute('aria-invalid');
        return;
      }
      if (!box) {
        box = document.createElement('p');
        box.className = 'field-error';
        if (input.id) box.id = input.id + '-error';
        holder.appendChild(box);
      }
      box.textContent = message;
      input.setAttribute('aria-invalid', 'true');
    },

    /** Remove every message of a form (called before a new check). */
    clearErrors: function (form) {
      Array.prototype.forEach.call(form.querySelectorAll('.field-error'), function (box) {
        box.remove();
      });
      Array.prototype.forEach.call(form.querySelectorAll('[aria-invalid]'), function (input) {
        input.removeAttribute('aria-invalid');
      });
    },

    /**
     * Check a list of [input, message] pairs.
     * Returns true when every field is valid.
     */
    check: function (pairs) {
      var valid = true;
      pairs.forEach(function (pair) {
        var input = pair[0];
        var message = pair[1];
        Validation.showFieldError(input, message);
        if (message) valid = false;
      });
      return valid;
    }
  };

  window.Validation = Validation;
})(window);
