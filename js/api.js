/* =====================================================================
 * SkillSwap - AJAX helper (js/api.js)
 * Course : Network and Web Programming (CNC111) - E-JUST
 * ---------------------------------------------------------------------
 * The only place where the browser talks to the server. Three small
 * functions, so a page never repeats fetch() code:
 *
 *   SkillSwapAPI.getJson('matches.php', {...})  -> JSON  (fetch + response.json)
 *   SkillSwapAPI.getXml('requests.php', {...})  -> XML   (fetch + DOMParser)
 *   SkillSwapAPI.postJson('profile.php', {...}) -> JSON  (fetch + JSON body)
 *
 * getJson/postJson always resolve with { ok, status, data }, so the page
 * can show the server's own message. getXml rejects with an Error when the
 * answer is not usable, and the page shows an error state.
 * ===================================================================== */
(function (window) {
  'use strict';

  var BASE = 'api/';

  function buildUrl(path, params) {
    var url = BASE + path;
    if (!params) return url;

    var query = new URLSearchParams();
    Object.keys(params).forEach(function (key) {
      var value = params[key];
      if (value === undefined || value === null || value === '') return;
      query.append(key, value);
    });
    var text = query.toString();
    return text === '' ? url : url + '?' + text;
  }

  /** Read a JSON answer even when the server answered with an error status. */
  function readJson(response) {
    return response.json().catch(function () {
      return {};
    }).then(function (data) {
      return { ok: response.ok, status: response.status, data: data };
    });
  }

  function getJson(path, params) {
    return fetch(buildUrl(path, params), {
      method: 'GET',
      credentials: 'same-origin',
      headers: { 'Accept': 'application/json' }
    }).then(readJson);
  }

  function postJson(path, body) {
    return fetch(BASE + path, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      body: JSON.stringify(body || {})
    }).then(readJson);
  }

  function getXml(path, params) {
    return fetch(buildUrl(path, params), {
      method: 'GET',
      credentials: 'same-origin',
      headers: { 'Accept': 'application/xml' }
    }).then(function (response) {
      return response.text().then(function (text) {
        var document_ = new DOMParser().parseFromString(text, 'application/xml');
        var root = document_.documentElement;

        if (document_.getElementsByTagName('parsererror').length > 0) {
          throw new Error('The answer from the server could not be read.');
        }
        // The endpoint answers 401 with <error>...</error> when the session is gone.
        if (!response.ok || (root && root.nodeName === 'error')) {
          throw new Error(
            (root && root.nodeName === 'error' && root.textContent)
              ? root.textContent
              : 'The list could not be loaded (status ' + response.status + ').'
          );
        }
        return document_;
      });
    });
  }

  window.SkillSwapAPI = {
    getJson: getJson,
    getXml: getXml,
    postJson: postJson
  };
})(window);
