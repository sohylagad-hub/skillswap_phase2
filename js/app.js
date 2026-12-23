/* =====================================================================
 * SkillSwap - page controller (js/app.js)
 * Course : Network and Web Programming (CNC111) - E-JUST
 * ---------------------------------------------------------------------
 * Each page has <body data-page="..."> and this file runs the matching
 * function from the `pages` object at the bottom.
 *
 *   home       nothing to do, the page is static
 *   auth       tabs, demo login and client-side checks before posting
 *   dashboard  edit skills and resources, save the profile as JSON
 *   matches    load the match list as JSON and render the cards
 *   profile    check the request form before it posts
 *   requests   load the request list as XML and answer requests as JSON
 *
 * All text that comes from the database is inserted with textContent
 * (through the h() helper), never with innerHTML, so a message or a name
 * cannot inject HTML into the page.
 * ===================================================================== */
(function () {
  'use strict';

  var API = window.SkillSwapAPI;
  var V = window.Validation;

  /* ------------------------------------------------------------------
   * 1. DOM helpers
   * ------------------------------------------------------------------ */
  function $(selector, root) {
    return (root || document).querySelector(selector);
  }

  /** h('li', { className: 'chip' }, 'Photoshop') -> <li class="chip">Photoshop</li> */
  function h(tag, props) {
    var element = document.createElement(tag);
    Object.keys(props || {}).forEach(function (key) {
      if (key === 'className') element.className = props[key];
      else if (key === 'text') element.textContent = props[key];
      else if (key.indexOf('on') === 0) element.addEventListener(key.slice(2), props[key]);
      else element.setAttribute(key, props[key]);
    });
    for (var i = 2; i < arguments.length; i++) {
      var child = arguments[i];
      if (child === null || child === undefined || child === false) continue;
      element.appendChild(typeof child === 'string' ? document.createTextNode(child) : child);
    }
    return element;
  }

  function clear(element) {
    while (element && element.firstChild) element.removeChild(element.firstChild);
  }

  function show(element, visible) {
    if (element) element.hidden = !visible;
  }

  function showAlert(element, message, type) {
    if (!element) return;
    element.textContent = message || '';
    element.className = 'alert alert-' + (type || 'error');
    element.hidden = !message;
  }

  var toastTimer;
  function toast(message) {
    var element = $('#toast');
    if (!element) return;
    element.textContent = message;
    element.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(function () {
      element.classList.remove('is-visible');
    }, 2600);
  }

  function initials(name) {
    return String(name || '?').split(/\s+/).slice(0, 2).map(function (word) {
      return word.charAt(0).toUpperCase();
    }).join('');
  }

  /** The JSON block that a PHP page prints for its script. */
  function readPageData() {
    var block = document.getElementById('page-data');
    if (!block) return {};
    try {
      return JSON.parse(block.textContent) || {};
    } catch (error) {
      return {};
    }
  }

  function chipList(container, skills, className, highlight) {
    clear(container);
    if (!skills.length) {
      container.appendChild(h('li', { className: 'muted small', text: 'Nothing added yet.' }));
      return;
    }
    var marks = (highlight || []).map(function (skill) { return skill.toLowerCase(); });
    skills.forEach(function (skill) {
      var extra = marks.indexOf(skill.toLowerCase()) !== -1 ? ' chip-match' : '';
      container.appendChild(h('li', { className: 'chip ' + (className || '') + extra, text: skill }));
    });
  }

  /** One resource row: type badge, title (linked only for http(s) URLs) and an optional Remove button. */
  function resourceItem(resource, onRemove) {
    var title = resource.url
      ? h('a', { href: resource.url, target: '_blank', rel: 'noopener noreferrer', text: resource.title })
      : h('span', { text: resource.title });

    var item = h('li', {},
      h('span', {}, h('span', { className: 'resource-type', text: resource.type }), title)
    );
    if (onRemove) {
      item.appendChild(h('button', {
        className: 'btn btn-outline btn-small',
        type: 'button',
        text: 'Remove',
        onclick: onRemove
      }));
    }
    return item;
  }

  /** Loading block used by the two AJAX pages. */
  function loadingState(title, text) {
    return h('div', { className: 'empty-state' }, h('h3', { text: title }), h('p', { text: text }));
  }

  /** Error block with a Retry button, used when an AJAX call fails. */
  function errorState(message, onRetry) {
    return h('div', { className: 'alert alert-error', role: 'alert' },
      h('p', { className: 'mb-0', text: message }),
      h('p', { className: 'mt-half' },
        h('button', { className: 'btn btn-small', type: 'button', text: 'Try again', onclick: onRetry })
      )
    );
  }

  /* ------------------------------------------------------------------
   * 2. Shared navigation
   * ------------------------------------------------------------------ */
  function setupNav() {
    var logout = $('#logout-btn');
    if (logout) {
      logout.addEventListener('click', function () {
        location.href = 'logout.php';
      });
    }
  }

  /* ------------------------------------------------------------------
   * PAGE: Home
   * ------------------------------------------------------------------ */
  function homePage() {
    /* static page */
  }

  /* ------------------------------------------------------------------
   * PAGE: Login / Sign up  (FR-01, FR-02)
   * ------------------------------------------------------------------ */
  function authPage() {
    var loginTab = $('#tab-login');
    var signupTab = $('#tab-signup');
    var loginPanel = $('#panel-login');
    var signupPanel = $('#panel-signup');

    function selectTab(name) {
      var isLogin = name === 'login';
      loginTab.setAttribute('aria-selected', String(isLogin));
      signupTab.setAttribute('aria-selected', String(!isLogin));
      loginPanel.hidden = !isLogin;
      signupPanel.hidden = isLogin;
    }

    loginTab.addEventListener('click', function () { selectTab('login'); });
    signupTab.addEventListener('click', function () { selectTab('signup'); });

    if (location.hash === '#signup') selectTab('signup');
    if (location.hash === '#login') selectTab('login');

    var demoButton = $('#fill-demo');
    if (demoButton) {
      demoButton.addEventListener('click', function () {
        $('#login-email').value = 'sara@ejust.edu.eg';
        $('#login-password').value = 'Demo@1234';
        $('#login-password').focus();
      });
    }

    /* ---- Login form ---- */
    var loginForm = $('#login-form');
    loginForm.addEventListener('submit', function (event) {
      event.preventDefault();
      V.clearErrors(loginForm);

      var emailInput = $('#login-email');
      var passwordInput = $('#login-password');
      var emailMessage = V.email(emailInput.value);
      var passwordMessage = passwordInput.value === '' ? 'Please enter your password.' : '';

      if (!V.check([[emailInput, emailMessage], [passwordInput, passwordMessage]])) {
        showAlert($('#login-error'), 'Please check the highlighted fields.', 'error');
        return;
      }
      showAlert($('#login-error'), '');
      loginForm.submit();          // the server checks everything again
    });

    /* ---- Sign-up form ---- */
    var signupForm = $('#signup-form');
    signupForm.addEventListener('submit', function (event) {
      event.preventDefault();
      V.clearErrors(signupForm);

      var nameInput = $('#signup-name');
      var emailInput = $('#signup-email');
      var majorInput = $('#signup-major');
      var passwordInput = $('#signup-password');
      var confirmInput = $('#signup-confirm');

      var pairs = [
        [nameInput, V.name(nameInput.value)],
        [emailInput, V.email(emailInput.value)],
        [majorInput, V.major(majorInput.value)],
        [passwordInput, V.password(passwordInput.value)],
        [confirmInput, V.confirm(confirmInput.value, passwordInput.value)]
      ];

      if (!V.check(pairs)) {
        showAlert($('#signup-error'), 'Please check the highlighted fields.', 'error');
        return;
      }
      showAlert($('#signup-error'), '');
      signupForm.submit();
    });
  }

  /* ------------------------------------------------------------------
   * PAGE: My Profile / Dashboard  (FR-03 .. FR-06)
   * ------------------------------------------------------------------ */
  function dashboardPage() {
    var data = readPageData();
    var limits = data.limits || {};
    var form = $('#profile-form');
    var alertBox = $('#profile-alert');
    var saveButton = $('#save-profile');

    // The lists being edited; they are written to the database on Save.
    var draft = {
      canTeach: (data.canTeach || []).slice(),
      wantToLearn: (data.wantToLearn || []).slice(),
      resources: (data.resources || []).slice()
    };

    function renderSkills(field, container, className) {
      clear(container);
      draft[field].forEach(function (skill) {
        var remove = h('button', {
          type: 'button',
          'aria-label': 'Remove ' + skill,
          text: '\u00d7',
          onclick: function () {
            draft[field] = draft[field].filter(function (item) { return item !== skill; });
            renderAll();
          }
        });
        container.appendChild(h('li', { className: 'chip ' + className }, skill, remove));
      });
    }

    function renderResources() {
      var list = $('#res-list');
      clear(list);
      draft.resources.forEach(function (resource) {
        list.appendChild(resourceItem(resource, function () {
          draft.resources = draft.resources.filter(function (item) { return item.id !== resource.id; });
          renderAll();
        }));
      });
    }

    function completenessNow() {
      var checks = [
        $('#p-name').value.trim() !== '',
        $('#p-major').value.trim() !== '',
        $('#p-bio').value.trim() !== '',
        $('#p-experience').value.trim() !== '',
        draft.canTeach.length > 0,
        draft.wantToLearn.length > 0,
        draft.resources.length > 0
      ];
      var done = checks.filter(Boolean).length;
      return Math.round((done / checks.length) * 100);
    }

    function renderSummary() {
      var name = $('#p-name').value.trim();
      var percent = completenessNow();
      $('#summary-name').textContent = name || 'Student';
      $('#summary-avatar').textContent = initials(name);
      $('#summary-percent').textContent = percent + '%';
      $('#summary-bar').style.width = percent + '%';
      $('#stat-teach').textContent = draft.canTeach.length;
      $('#stat-learn').textContent = draft.wantToLearn.length;
      $('#stat-resources').textContent = draft.resources.length;
    }

    function renderAll() {
      renderSkills('canTeach', $('#teach-list'), '');
      renderSkills('wantToLearn', $('#learn-list'), 'chip-learn');
      renderResources();
      renderSummary();
    }

    function addSkill(field, inputSelector) {
      var input = $(inputSelector);
      var message = V.skill(input.value);
      if (message) {
        toast(message);
        return;
      }
      var value = input.value.trim().replace(/\s+/g, ' ');
      var duplicate = draft[field].some(function (skill) {
        return skill.toLowerCase() === value.toLowerCase();
      });
      if (duplicate) {
        toast('"' + value + '" is already in the list.');
        return;
      }
      if (draft[field].length >= (limits.skills || 15)) {
        toast('You can list up to ' + (limits.skills || 15) + ' skills.');
        return;
      }
      draft[field].push(value);
      input.value = '';
      renderAll();
      input.focus();
    }

    $('#teach-add').addEventListener('click', function () { addSkill('canTeach', '#teach-input'); });
    $('#learn-add').addEventListener('click', function () { addSkill('wantToLearn', '#learn-input'); });

    [['#teach-input', 'canTeach'], ['#learn-input', 'wantToLearn']].forEach(function (pair) {
      $(pair[0]).addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
          event.preventDefault();
          addSkill(pair[1], pair[0]);
        }
      });
    });

    $('#res-add').addEventListener('click', function () {
      var titleInput = $('#res-title');
      var urlInput = $('#res-url');

      var titleMessage = V.resourceTitle(titleInput.value);
      var urlMessage = V.url(urlInput.value);
      if (!V.check([[titleInput, titleMessage], [urlInput, urlMessage]])) {
        return;
      }
      if (draft.resources.length >= (limits.resources || 10)) {
        toast('You can add up to ' + (limits.resources || 10) + ' resources.');
        return;
      }

      draft.resources.push({
        id: 'new_' + Date.now(),
        type: $('#res-type').value,
        title: titleInput.value.trim(),
        url: urlInput.value.trim()
      });
      titleInput.value = '';
      urlInput.value = '';
      renderAll();
    });

    ['#p-name', '#p-major', '#p-bio', '#p-experience'].forEach(function (selector) {
      $(selector).addEventListener('input', renderSummary);
    });

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      V.clearErrors(form);
      showAlert(alertBox, '');

      var nameInput = $('#p-name');
      var majorInput = $('#p-major');
      if (!V.check([[nameInput, V.name(nameInput.value)], [majorInput, V.major(majorInput.value)]])) {
        showAlert(alertBox, 'Please check the highlighted fields.', 'error');
        return;
      }

      var preference = document.querySelector('input[name="teachingPref"]:checked');
      var payload = {
        name: nameInput.value.trim(),
        major: majorInput.value.trim(),
        year: $('#p-year').value,
        bio: $('#p-bio').value.trim(),
        experience: $('#p-experience').value.trim(),
        teachingPref: preference ? preference.value : 'both',
        canTeach: draft.canTeach,
        wantToLearn: draft.wantToLearn,
        resources: draft.resources.map(function (resource) {
          return { type: resource.type, title: resource.title, url: resource.url };
        })
      };

      saveButton.disabled = true;
      saveButton.textContent = 'Saving...';

      API.postJson('profile.php', payload).then(function (response) {
        var body = response.data || {};

        if (!response.ok || !body.ok) {
          var errors = body.errors || {};
          var map = {
            name: '#p-name', major: '#p-major', bio: '#p-bio', experience: '#p-experience',
            year: '#p-year', canTeach: '#teach-input', wantToLearn: '#learn-input', resources: '#res-title'
          };
          Object.keys(errors).forEach(function (key) {
            var input = map[key] ? $(map[key]) : null;
            if (input) V.showFieldError(input, errors[key]);
          });
          showAlert(alertBox, body.error || 'The profile could not be saved.', 'error');
          return;
        }

        // Keep the saved values so the summary matches the database.
        draft.canTeach = body.user.canTeach;
        draft.wantToLearn = body.user.wantToLearn;
        draft.resources = body.user.resources.map(function (resource) {
          return { id: resource.id, type: resource.type, title: resource.title, url: resource.url };
        });
        renderAll();
        showAlert(alertBox, body.message || 'Profile saved.', 'success');
        toast('Profile saved');
      }).catch(function () {
        showAlert(alertBox, 'Could not reach the server. Please try again.', 'error');
      }).then(function () {
        saveButton.disabled = false;
        saveButton.textContent = 'Save profile';
      });
    });

    renderAll();
  }

  /* ------------------------------------------------------------------
   * PAGE: Find Matches  (FR-07)
   * ------------------------------------------------------------------ */
  function matchesPage() {
    var results = $('#match-results');
    var search = $('#match-search');
    var only = $('#reciprocal-only');
    var summary = $('#match-summary');
    var timer = null;
    var latestRequest = 0;

    function card(entry) {
      var badge = h('span', {
        className: 'badge ' + (entry.reciprocal ? 'badge-reciprocal' : 'badge-partial'),
        text: entry.reciprocal ? 'Two-way match' : 'One-way match'
      });

      var body = h('div', { className: 'match-body' },
        h('div', { className: 'row row-between' },
          h('h3', { text: entry.name }),
          badge
        ),
        h('p', {
          className: 'muted small',
          text: [entry.major, entry.year ? 'Year ' + entry.year : ''].filter(Boolean).join(' \u00b7 ') || 'Student'
        })
      );

      if (entry.youCanTeach.length) {
        body.appendChild(h('p', { className: 'match-line' },
          h('strong', { text: 'You can teach: ' }), entry.youCanTeach.join(', ')));
      }
      if (entry.theyCanTeach.length) {
        body.appendChild(h('p', { className: 'match-line' },
          h('strong', { text: 'They can teach you: ' }), entry.theyCanTeach.join(', ')));
      }

      body.appendChild(h('div', { className: 'match-actions' },
        h('a', { className: 'btn btn-small', href: 'profile.php?id=' + encodeURIComponent(entry.id), text: 'View profile' })));

      return h('article', { className: 'card match-card' },
        h('div', { className: 'avatar', 'aria-hidden': 'true', text: initials(entry.name) }),
        body
      );
    }

    function renderList(body) {
      clear(results);
      var count = body.count;

      summary.textContent = count + (count === 1 ? ' student matches' : ' students match') + ' your skills and goals.';

      if (!body.hasSkills) {
        results.appendChild(h('div', { className: 'empty-state' },
          h('h3', { text: 'Add your skills first' }),
          h('p', { text: 'We need your "Can teach" and "Want to learn" lists to find matches.' }),
          h('a', { className: 'btn', href: 'dashboard.php', text: 'Go to my profile' })));
        return;
      }
      if (count === 0) {
        results.appendChild(h('div', { className: 'empty-state' },
          h('h3', { text: 'No matches found' }),
          h('p', { text: 'Try removing the filters or adding more skills to your profile.' })));
        return;
      }
      body.matches.forEach(function (entry) {
        results.appendChild(card(entry));
      });
    }

    function load() {
      var requestId = ++latestRequest;
      results.setAttribute('aria-busy', 'true');
      clear(results);
      results.appendChild(loadingState('Loading matches...', 'Looking for students who share your skills.'));

      API.getJson('matches.php', {
        q: search.value.trim(),
        reciprocal: only.checked ? '1' : ''
      }).then(function (response) {
        if (requestId !== latestRequest) return;      // a newer search already started
        results.setAttribute('aria-busy', 'false');

        if (!response.ok || !response.data.ok) {
          showError(response.data.error || 'The matches could not be loaded.');
          return;
        }
        renderList(response.data);
      }).catch(function () {
        if (requestId !== latestRequest) return;
        results.setAttribute('aria-busy', 'false');
        showError('Could not reach the server. Check your connection and try again.');
      });
    }

    function showError(message) {
      clear(results);
      summary.textContent = 'Students whose skills and goals complement yours.';
      results.appendChild(errorState(message, load));
    }

    search.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(load, 250);
    });
    only.addEventListener('change', load);

    load();
  }

  /* ------------------------------------------------------------------
   * PAGE: Student profile + send request  (FR-08, FR-09)
   * ------------------------------------------------------------------ */
  function profilePage() {
    var form = $('#request-form');
    if (!form) return;

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      V.clearErrors(form);

      var messageInput = $('#request-message');
      var messageError = V.message(messageInput.value);
      if (messageError) {
        V.showFieldError(messageInput, messageError);
        return;
      }
      if (!$('#offer-skill').value || !$('#want-skill').value) {
        toast('Choose the skill you offer and the skill you want.');
        return;
      }
      form.submit();      // the server checks the request again
    });
  }

  /* ------------------------------------------------------------------
   * PAGE: My Requests  (FR-10)
   * ------------------------------------------------------------------ */
  function requestsPage() {
    var list = $('#requests-list');
    var activeTab = 'received';
    var latestRequest = 0;

    function readRequest(node) {
      var messageNode = node.getElementsByTagName('message')[0];
      return {
        id: node.getAttribute('id'),
        status: node.getAttribute('status'),
        createdAt: node.getAttribute('created-at'),
        otherId: node.getAttribute('other-id'),
        otherName: node.getAttribute('other-name'),
        offeredSkill: node.getAttribute('offered-skill'),
        requestedSkill: node.getAttribute('requested-skill'),
        message: messageNode ? messageNode.textContent : ''
      };
    }

    function requestCard(request, incoming) {
      var title = incoming
        ? request.otherName + ' wants to exchange skills'
        : 'Request to ' + request.otherName;

      var summaryLine = incoming
        ? h('p', {},
            h('strong', { text: request.otherName }), ' offers to teach ',
            h('strong', { text: request.offeredSkill }), ' and wants to learn ',
            h('strong', { text: request.requestedSkill }), ' from you.')
        : h('p', {},
            'You offer to teach ', h('strong', { text: request.offeredSkill }),
            ' and ask to learn ', h('strong', { text: request.requestedSkill }), '.');

      var card = h('article', { className: 'card request-card' },
        h('div', { className: 'request-meta' },
          h('h3', { text: title }),
          h('span', {
            className: 'badge badge-' + request.status,
            text: request.status.charAt(0).toUpperCase() + request.status.slice(1)
          })
        ),
        h('p', { className: 'muted small', text: request.createdAt }),
        summaryLine
      );

      if (request.message) {
        card.appendChild(h('div', { className: 'request-message', text: request.message }));
      }

      if (incoming && request.status === 'pending') {
        card.appendChild(h('div', { className: 'row' },
          h('button', {
            className: 'btn btn-success btn-small', type: 'button', text: 'Accept',
            onclick: function () { decide(request.id, 'accepted'); }
          }),
          h('button', {
            className: 'btn btn-danger btn-small', type: 'button', text: 'Reject',
            onclick: function () { decide(request.id, 'rejected'); }
          }),
          h('a', {
            className: 'btn btn-outline btn-small',
            href: 'profile.php?id=' + encodeURIComponent(request.otherId),
            text: 'View profile'
          })));
      } else {
        card.appendChild(h('a', {
          className: 'btn btn-outline btn-small',
          href: 'profile.php?id=' + encodeURIComponent(request.otherId),
          text: 'View profile'
        }));
      }
      return card;
    }

    function updateCounters(root) {
      $('#count-received').textContent = root.getAttribute('received-count') || '0';
      $('#count-sent').textContent = root.getAttribute('sent-count') || '0';

      var pill = $('#nav-request-count');
      var pending = Number(root.getAttribute('pending-count') || 0);
      if (pill) {
        pill.textContent = pending;
        pill.hidden = pending === 0;
      }
    }

    function render(documents) {
      clear(list);

      if (!documents.length) {
        list.appendChild(h('div', { className: 'empty-state' },
          h('h3', { text: activeTab === 'received' ? 'No requests received yet' : 'You have not sent any requests' }),
          h('p', { text: activeTab === 'received' ? 'When a student asks for an exchange you will see it here.' : 'Find a match and send your first request.' }),
          activeTab === 'sent' ? h('a', { className: 'btn', href: 'matches.php', text: 'Find matches' }) : null));
        return;
      }
      documents.forEach(function (request) {
        list.appendChild(requestCard(request, activeTab === 'received'));
      });
    }

    function load() {
      var requestId = ++latestRequest;
      list.setAttribute('aria-busy', 'true');
      clear(list);
      list.appendChild(loadingState('Loading requests...', 'Reading your ' + activeTab + ' requests.'));

      API.getXml('requests.php', { box: activeTab }).then(function (document_) {
        if (requestId !== latestRequest) return;
        list.setAttribute('aria-busy', 'false');

        updateCounters(document_.documentElement);
        var nodes = Array.prototype.slice.call(document_.getElementsByTagName('request'));
        render(nodes.map(readRequest));
      }).catch(function (error) {
        if (requestId !== latestRequest) return;
        list.setAttribute('aria-busy', 'false');
        clear(list);
        list.appendChild(errorState(error.message || 'The requests could not be loaded.', load));
      });
    }

    function decide(requestId, decision) {
      API.postJson('respond.php', { request_id: Number(requestId), decision: decision }).then(function (response) {
        if (!response.ok || !response.data.ok) {
          toast((response.data && response.data.error) || 'The request could not be updated.');
          return;
        }
        toast('Request ' + decision);
        load();
      }).catch(function () {
        toast('Could not reach the server. Please try again.');
      });
    }

    Array.prototype.forEach.call(document.querySelectorAll('.tab[data-tab]'), function (tab) {
      tab.addEventListener('click', function () {
        activeTab = tab.getAttribute('data-tab');
        Array.prototype.forEach.call(document.querySelectorAll('.tab[data-tab]'), function (other) {
          other.setAttribute('aria-selected', String(other === tab));
        });
        load();
      });
    });

    load();
  }

  /* ------------------------------------------------------------------
   * 3. Start-up
   * ------------------------------------------------------------------ */
  var pages = {
    home: homePage,
    auth: authPage,
    dashboard: dashboardPage,
    matches: matchesPage,
    profile: profilePage,
    requests: requestsPage
  };

  document.addEventListener('DOMContentLoaded', function () {
    setupNav();
    var page = document.body.getAttribute('data-page');
    if (pages[page]) pages[page]();
  });
})();
