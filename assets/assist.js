(function ($) {
  'use strict';

  var config = window.ExyoneToolkitAssistConfig || {};
  var autoAlias = isEnabled(config.auto_alias);
  var reorderEditor = isEnabled(config.reorder_editor);

  var CHARSETS = {
    alnum: 'abcdefghijklmnopqrstuvwxyz0123456789',
    lower: 'abcdefghijklmnopqrstuvwxyz',
    upper: 'ABCDEFGHIJKLMNOPQRSTUVWXYZ',
    num: '0123456789',
    hex: '0123456789abcdef',
    url: 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_'
  };

  function isEnabled(value) {
    return value !== false && value !== 0 && value !== '0' &&
      value !== 'off' && value !== 'close';
  }

  var lsObj = {
    setItem: function (key, value) {
      localStorage.setItem(key, JSON.stringify(value));
    },
    getItem: function (key, def) {
      if (def === undefined) {
        def = '';
      }
      var item = localStorage.getItem(key);
      if (item) {
        return JSON.parse(item);
      }
      return def;
    }
  };

  function fnEdtMore() {
    var strMore;
    if (typeof window.EDITORMD === 'object') {
      strMore = 'xn<!--more-->xf';
    } else {
      strMore = '<hr class="more" />';
    }
    if (typeof window.editor_api === 'undefined') {
      return;
    }
    window.editor_api.editor.content.insert(strMore);
    var oBody = window.editor_api.editor.content.get();
    oBody = oBody.replace(/[\r\n]*xn<!--more-->xf[\r\n]*/, '\n\n<!--more-->\n\n');
    window.editor_api.editor.content.put(oBody);
    window.editor_api.editor.intro.put('');
  }

  function pad(value, length) {
    var out = String(value);
    while (out.length < length) {
      out = '0' + out;
    }
    return out.slice(-length);
  }

  function pad2(value) {
    return pad(value, 2);
  }

  function randomString(length, type) {
    var chars = CHARSETS[type || 'alnum'];
    var out = '';
    for (var i = 0; i < length; i++) {
      out += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    return out;
  }

  function uuid4() {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
      var r = Math.floor(Math.random() * 16);
      var v = c === 'x' ? r : ((r & 0x3) | 0x8);
      return v.toString(16);
    });
  }

  function clampLength(value, fallback) {
    var n = parseInt(value, 10);
    if (isNaN(n)) {
      n = fallback;
    }
    return Math.min(128, Math.max(1, n));
  }

  function sanitizeAlias(value) {
    return String(value)
      .replace(/[\s\/\\]+/g, '-')
      .replace(/[^\w\u4e00-\u9fa5-]+/g, '-')
      .replace(/-+/g, '-')
      .replace(/^-+|-+$/g, '');
  }

  function renderAlias(format, ctx) {
    ctx = ctx || {};
    var date = ctx.date || new Date();
    var year = date.getFullYear();
    var shortYear = year % 100;
    var month = date.getMonth() + 1;
    var day = date.getDate();
    var hour = date.getHours();
    var minute = date.getMinutes();
    var second = date.getSeconds();
    var millis = date.getTime();
    var seq = ctx.seq || 1;

    var tokens = {
      Y: String(year),
      y: pad2(shortYear),
      m: pad2(month),
      d: pad2(day),
      H: pad2(hour),
      i: pad2(minute),
      s: pad2(second),
      w: String(date.getDay()),
      ymd: pad2(shortYear) + pad2(month) + pad2(day),
      Ymd: String(year) + pad2(month) + pad2(day),
      his: pad2(hour) + pad2(minute) + pad2(second),
      date: String(year) + '-' + pad2(month) + '-' + pad2(day),
      datetime: String(year) + pad2(month) + pad2(day) + pad2(hour) + pad2(minute) + pad2(second),
      timestamp: Math.floor(millis / 1000).toString(),
      'timestamp-ms': millis.toString(),
      base36: millis.toString(36),
      uniqid: millis.toString(36) + randomString(6),
      uuid: uuid4(),
      nanoid: randomString(21, 'url'),
      code: randomString(6, 'num'),
      seq: String(seq),
      uid: (config.uid === undefined ? 0 : config.uid).toString(),
      username: sanitizeAlias(config.username || ''),
      title: sanitizeAlias(ctx.title || '')
    };

    var dynamic = [
      [/^str-random-(\d+)$/, 'alnum'],
      [/^str-lower-(\d+)$/, 'lower'],
      [/^str-upper-(\d+)$/, 'upper'],
      [/^str-num-(\d+)$/, 'num'],
      [/^str-hex-(\d+)$/, 'hex']
    ];

    return (format || '{Y}{m}{d}{timestamp}').replace(/\{([A-Za-z0-9_-]+)\}/g, function (match, key) {
      if (tokens[key] !== undefined) {
        return tokens[key];
      }
      for (var j = 0; j < dynamic.length; j++) {
        var found = dynamic[j][0].exec(key);
        if (found) {
          return randomString(clampLength(found[1], 8), dynamic[j][1]);
        }
      }
      return match;
    });
  }

  function fnAutoAlias() {
    var form = document.forms['edit'];
    if (!form || !form.edtAlias || form.edtAlias.value.trim() !== '') {
      return;
    }

    var date = new Date();
    var dayKey = date.getFullYear().toString() + pad2(date.getMonth() + 1) + pad2(date.getDate());
    var format = config.alias_format || '{Y}{m}{d}{timestamp}';
    var lstDay = lsObj.getItem('lstDay', '0');
    var listUsed = lsObj.getItem('listUsed', []);
    if (!Array.isArray(listUsed)) {
      listUsed = [];
    }
    if (lstDay !== dayKey) {
      lstDay = dayKey;
      listUsed = [];
    }

    var title = form.edtTitle ? form.edtTitle.value : '';
    var baseCtx = { date: date, title: title, seq: listUsed.length + 1 };
    var alias = '';
    for (var i = 0; i < 20; i++) {
      var ctx = { date: date, title: title, seq: listUsed.length + 1 + i };
      alias = sanitizeAlias(renderAlias(format, ctx));
      if (alias !== '' && listUsed.indexOf(alias) === -1) {
        break;
      }
      alias = '';
    }
    if (alias === '') {
      alias = sanitizeAlias(renderAlias(format, baseCtx));
    }
    if (alias === '') {
      return;
    }

    listUsed.push(alias);
    lsObj.setItem('lstDay', lstDay);
    lsObj.setItem('listUsed', listUsed);
    form.edtAlias.value = alias;
  }

  function fnMove() {
    $('#edtTitle').unwrap();
    $('#alias').appendTo('#divEditTitle').removeClass('editmod2');
    $('#tags,#ulTag').appendTo('#divEditTitle').removeClass('editmod2');
  }

  $(function () {
    if (autoAlias) {
      var aliasLink = $('<a href="javascript:;" class="exyone-toolkit-assist-alias"> 「生成别名」</a>');
      $('#edtAlias').after(aliasLink);
      aliasLink.on('click', function (event) {
        event.preventDefault();
        fnAutoAlias();
      });
    }

    if ($('.edt-more').length === 0) {
      var moreLink = $('<a href="javascript:;" data-plugin="exyone-toolkit-assist-tools" ' +
        'title="插入摘要分隔符" class="edt-more">「摘要分隔」</a>');
      $('#msg').after(moreLink);
      moreLink.on('click', function (event) {
        event.preventDefault();
        fnEdtMore();
      });
    }

    if (reorderEditor && window.__ADMIN_JS_CONFIG_URL__ === undefined) {
      fnMove();
    }

    if (autoAlias) {
      fnAutoAlias();
    }
  });
})(jQuery);
