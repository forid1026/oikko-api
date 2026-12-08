/*
 * Small rich-text editor for the Service form, so editors never type HTML tags.
 *
 * Usage: <textarea data-rich="block|inline|lines">...</textarea>
 *   block  : paragraphs, a heading, bullet / numbered lists, bold, italic, links  (section text, card text, fees)
 *   inline : bold, italic, links, line breaks                                    (intro, note box, tool messages)
 *   lines  : like inline, but every line stays a separate line (\n)              (table rows: "cell | cell | cell")
 *
 * The real <textarea> stays in the form (hidden), so field names, the repeater and saving are unchanged.
 * The textarea is only rewritten after the user edits the field, so untouched content is saved byte for byte.
 * Output uses only the tags the API already allows (<p> <b> <i> <a href> <ul> <ol> <li> <br>, plus <h3>).
 */
(function () {
    "use strict";

    var SAFE_HREF = /^(https?:\/\/|mailto:|tel:|\/|#)/i;
    var BLOCK_TAGS = { P: 1, DIV: 1, H1: 1, H2: 1, H3: 1, H4: 1, H5: 1, H6: 1, UL: 1, OL: 1, LI: 1, BLOCKQUOTE: 1 };

    var BUTTONS = {
        block: ["bold", "italic", "|", "h3", "p", "|", "ul", "ol", "|", "link", "unlink", "|", "clear"],
        inline: ["bold", "italic", "|", "link", "unlink", "|", "clear"],
        lines: ["bold", "italic", "|", "link", "unlink", "|", "clear"],
    };
    var LABELS = {
        bold: ['<i class="fa-solid fa-bold"></i>', "Bold (Ctrl+B)"],
        italic: ['<i class="fa-solid fa-italic"></i>', "Italic (Ctrl+I)"],
        h3: ["H", "Heading"],
        p: ['<i class="fa-solid fa-paragraph"></i>', "Normal paragraph"],
        ul: ['<i class="fa-solid fa-list-ul"></i>', "Bullet list"],
        ol: ['<i class="fa-solid fa-list-ol"></i>', "Numbered list"],
        link: ['<i class="fa-solid fa-link"></i>', "Add link"],
        unlink: ['<i class="fa-solid fa-link-slash"></i>', "Remove link"],
        clear: ['<i class="fa-solid fa-text-slash"></i>', "Clear formatting"],
    };

    /* ---------- HTML helpers ---------- */

    function esc(s) {
        return s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/ /g, " ");
    }
    function escAttr(s) {
        return esc(s).replace(/"/g, "&quot;");
    }

    /** Parses HTML without running anything (template content is inert). */
    function parse(html) {
        var t = document.createElement("template");
        t.innerHTML = html;
        return t.content;
    }

    /** Copies only allowed tags into a fresh, safe fragment for display in the editor. */
    function safeClone(src) {
        var out = document.createDocumentFragment();
        src.childNodes.forEach(function (n) {
            if (n.nodeType === 3) {
                out.appendChild(document.createTextNode(n.nodeValue));
                return;
            }
            if (n.nodeType !== 1) return;
            var tag = n.tagName, el = null;
            if (tag === "B" || tag === "STRONG") el = document.createElement("b");
            else if (tag === "I" || tag === "EM") el = document.createElement("i");
            else if (/^H[1-6]$/.test(tag)) el = document.createElement("h3");
            else if (tag === "P" || tag === "UL" || tag === "OL" || tag === "LI" || tag === "BR") el = document.createElement(tag.toLowerCase());
            else if (tag === "A") {
                var href = (n.getAttribute("href") || "").trim();
                if (SAFE_HREF.test(href)) {
                    el = document.createElement("a");
                    el.setAttribute("href", href);
                }
            }
            if (el) {
                if (tag !== "BR") el.appendChild(safeClone(n));
                out.appendChild(el);
            } else {
                out.appendChild(safeClone(n)); // unknown tag: keep its text only
            }
        });
        return out;
    }

    /** Inline content (bold, italic, links, text). "br" decides what a line break becomes. */
    function inlineHtml(node, br) {
        var s = "";
        node.childNodes.forEach(function (n) {
            if (n.nodeType === 3) {
                s += esc(n.nodeValue);
                return;
            }
            if (n.nodeType !== 1) return;
            var tag = n.tagName;
            if (tag === "BR") s += br;
            else if (tag === "B" || tag === "STRONG") s += wrap("b", inlineHtml(n, br));
            else if (tag === "I" || tag === "EM") s += wrap("i", inlineHtml(n, br));
            else if (tag === "A") {
                var href = (n.getAttribute("href") || "").trim(), inner = inlineHtml(n, br);
                s += SAFE_HREF.test(href) && inner.trim() ? '<a href="' + escAttr(href) + '">' + inner + "</a>" : inner;
            } else if (BLOCK_TAGS[tag]) {
                // a block inside inline content (e.g. a pasted <div>): keep it on its own line
                var inner2 = inlineHtml(n, br);
                if (inner2.trim()) s += (s && !endsWith(s, br) ? br : "") + inner2 + br;
            } else s += inlineHtml(n, br);
        });
        return s;
    }
    function wrap(tag, inner) {
        return inner.trim() ? "<" + tag + ">" + inner + "</" + tag + ">" : inner;
    }
    function endsWith(s, end) {
        return s.slice(-end.length) === end;
    }
    function tidy(s, br) {
        // drop leading / trailing line breaks and spaces
        while (endsWith(s, br)) s = s.slice(0, -br.length);
        while (s.indexOf(br) === 0) s = s.slice(br.length);
        return s.trim();
    }

    /** Block content: paragraphs, one heading level, lists. Loose text is wrapped in <p>. */
    function blockHtml(root) {
        var out = [], run = document.createElement("div");
        function flush() {
            var inner = tidy(inlineHtml(run, "<br>"), "<br>");
            if (inner) out.push("<p>" + inner + "</p>");
            run = document.createElement("div");
        }
        root.childNodes.forEach(function (n) {
            var tag = n.nodeType === 1 ? n.tagName : "";
            if (tag === "P" || tag === "DIV" || tag === "BLOCKQUOTE") {
                flush();
                // a <div> may itself hold lists or headings (pasted content)
                if ([].some.call(n.children, function (c) { return BLOCK_TAGS[c.tagName]; })) out.push(blockHtml(n));
                else {
                    var p = tidy(inlineHtml(n, "<br>"), "<br>");
                    if (p) out.push("<p>" + p + "</p>");
                }
            } else if (/^H[1-6]$/.test(tag)) {
                flush();
                var h = tidy(inlineHtml(n, " "), " ");
                if (h) out.push("<h3>" + h + "</h3>");
            } else if (tag === "UL" || tag === "OL") {
                flush();
                var items = [];
                [].forEach.call(n.children, function (li) {
                    var t = tidy(inlineHtml(li, "<br>"), "<br>");
                    if (t) items.push("<li>" + t + "</li>");
                });
                if (items.length) out.push("<" + tag.toLowerCase() + ">" + items.join("") + "</" + tag.toLowerCase() + ">");
            } else {
                run.appendChild(n.cloneNode(true));
            }
        });
        flush();
        return out.join("");
    }

    /* ---------- editor ---------- */

    function serialize(ed, mode, original) {
        if (mode === "lines") return tidy(inlineHtml(ed, "\n"), "\n").replace(/[ \t]+\n/g, "\n");
        if (mode === "inline") return tidy(inlineHtml(ed, "<br>"), "<br>");
        var html = blockHtml(ed);
        // A field that already held plain text (no paragraphs) stays without <p> while it is a single paragraph.
        // Empty / new fields get <p>, like the existing service content.
        if (original.trim() && !/<(p|ul|ol|h\d)\b/i.test(original) && /^<p>(?:(?!<p>).)*<\/p>$/.test(html)) html = html.slice(3, -4);
        return html;
    }

    function display(value, mode) {
        var v = value || "";
        if (mode === "lines") v = v.replace(/\r\n|\r|\n/g, "<br>");
        else if (mode === "block" && v.trim() && !/<(p|ul|ol|h\d|br)\b/i.test(v)) {
            // plain text: show blank-line separated paragraphs
            v = v.split(/\n\s*\n/).map(function (p) { return "<p>" + p.replace(/\n/g, "<br>") + "</p>"; }).join("");
        }
        return safeClone(parse(v));
    }

    function exec(cmd, val) {
        document.execCommand(cmd, false, val === undefined ? null : val);
    }

    function currentBlock(ed) {
        var sel = window.getSelection();
        if (!sel.rangeCount) return null;
        var n = sel.anchorNode;
        while (n && n !== ed) {
            if (n.nodeType === 1 && BLOCK_TAGS[n.tagName]) return n;
            n = n.parentNode;
        }
        return null;
    }

    function addLink(ed) {
        var sel = window.getSelection();
        var range = sel.rangeCount ? sel.getRangeAt(0).cloneRange() : null;
        var current = sel.anchorNode && sel.anchorNode.parentElement ? sel.anchorNode.parentElement.closest("a") : null;
        var url = window.prompt("Link address (for example https://www.gov.uk)", current ? current.getAttribute("href") : "https://");
        if (url === null) return;
        url = url.trim();
        if (!url || url === "https://") return;
        if (!SAFE_HREF.test(url)) {
            if (/^[\w.-]+\.[a-z]{2,}/i.test(url)) url = "https://" + url;
            else return window.alert("Please enter a full web address starting with https://");
        }
        ed.focus();
        if (range) {
            sel.removeAllRanges();
            sel.addRange(range);
        }
        if (current) current.setAttribute("href", url);
        else if (sel.isCollapsed) exec("insertHTML", '<a href="' + escAttr(url) + '">' + esc(url) + "</a>");
        else exec("createLink", url);
    }

    function run(action, ed, mode) {
        ed.focus();
        switch (action) {
            case "bold": exec("bold"); break;
            case "italic": exec("italic"); break;
            case "h3": {
                var b = currentBlock(ed);
                exec("formatBlock", b && b.tagName === "H3" ? "<p>" : "<h3>");
                break;
            }
            case "p": exec("formatBlock", "<p>"); break;
            case "ul": exec("insertUnorderedList"); break;
            case "ol": exec("insertOrderedList"); break;
            case "link": addLink(ed); break;
            case "unlink": exec("unlink"); break;
            case "clear":
                exec("removeFormat");
                exec("unlink");
                if (mode === "block") exec("formatBlock", "<p>");
                break;
        }
    }

    function updateState(bar, ed) {
        var inside = ed.contains(window.getSelection().anchorNode);
        bar.querySelectorAll("[data-rt]").forEach(function (btn) {
            var a = btn.dataset.rt, on = false;
            if (inside) {
                if (a === "bold" || a === "italic") on = document.queryCommandState(a);
                else if (a === "ul") on = document.queryCommandState("insertUnorderedList");
                else if (a === "ol") on = document.queryCommandState("insertOrderedList");
                else if (a === "h3") { var b = currentBlock(ed); on = !!b && b.tagName === "H3"; }
            }
            btn.classList.toggle("on", on);
        });
    }

    function enhance(ta) {
        if (ta.dataset.rtReady) return;
        ta.dataset.rtReady = "1";
        var mode = BUTTONS[ta.dataset.rich] ? ta.dataset.rich : "block";
        var original = ta.value;

        var box = document.createElement("div");
        box.className = "rt rt-" + mode;

        var bar = document.createElement("div");
        bar.className = "rt-bar";
        bar.setAttribute("role", "toolbar");
        BUTTONS[mode].forEach(function (a) {
            if (a === "|") {
                var sep = document.createElement("span");
                sep.className = "rt-sep";
                bar.appendChild(sep);
                return;
            }
            var btn = document.createElement("button");
            btn.type = "button";
            btn.className = "rt-btn";
            btn.dataset.rt = a;
            btn.innerHTML = LABELS[a][0];
            btn.title = LABELS[a][1];
            btn.setAttribute("aria-label", LABELS[a][1]);
            bar.appendChild(btn);
        });

        var ed = document.createElement("div");
        ed.className = "rt-ed";
        ed.contentEditable = "true";
        ed.setAttribute("role", "textbox");
        ed.setAttribute("aria-multiline", "true");
        if (ta.placeholder) ed.dataset.ph = ta.placeholder;
        ed.style.minHeight = Math.max(2, parseInt(ta.getAttribute("rows"), 10) || 3) * 1.6 + 1 + "em";
        ed.appendChild(display(original, mode));

        box.appendChild(bar);
        box.appendChild(ed);
        ta.parentNode.insertBefore(box, ta.nextSibling);
        ta.hidden = true;

        var label = ta.parentNode.querySelector("label");
        if (label) label.addEventListener("click", function () { ed.focus(); });

        function sync() {
            ta.value = serialize(ed, mode, original);
            ta.dispatchEvent(new Event("input", { bubbles: true }));
        }

        bar.addEventListener("mousedown", function (e) {
            if (e.target.closest("[data-rt]")) e.preventDefault(); // keep the text selection
        });
        bar.addEventListener("click", function (e) {
            var btn = e.target.closest("[data-rt]");
            if (!btn) return;
            run(btn.dataset.rt, ed, mode);
            sync();
            updateState(bar, ed);
        });

        ed.addEventListener("input", sync);
        ed.addEventListener("keydown", function (e) {
            if (e.key === "Enter" && mode !== "block") {
                e.preventDefault();
                exec("insertLineBreak");
            }
        });
        ed.addEventListener("paste", function (e) {
            // paste as plain text so no foreign styles or tags come in
            e.preventDefault();
            var text = (e.clipboardData || window.clipboardData).getData("text/plain");
            exec("insertText", text);
        });
        ed.addEventListener("drop", function (e) { e.preventDefault(); });
        ["keyup", "mouseup", "focus"].forEach(function (ev) {
            ed.addEventListener(ev, function () { updateState(bar, ed); });
        });
    }

    function enhanceAll(root) {
        (root.querySelectorAll ? root : document).querySelectorAll("textarea[data-rich]").forEach(enhance);
        if (root.matches && root.matches("textarea[data-rich]")) enhance(root);
    }

    function injectCss() {
        if (document.getElementById("rt-css")) return;
        var css =
            // colours come from the admin theme variables, so light and dark mode both work
            ".rt{border:1px solid var(--u-line,#d1d5db);border-radius:10px;background:var(--u-card,#fff);overflow:hidden}" +
            ".rt:focus-within{border-color:var(--u-p,#4f46e5);box-shadow:0 0 0 3px rgba(79,70,229,.18)}" +
            ".rt-bar{display:flex;flex-wrap:wrap;align-items:center;gap:2px;padding:4px 6px;border-bottom:1px solid var(--u-line,#e5e7eb);background:var(--u-soft,#f8fafc)}" +
            ".rt-btn{min-width:30px;height:28px;padding:0 7px;border:0;border-radius:6px;background:transparent;color:var(--u-text,#0f172a);font:700 13px/1 inherit;cursor:pointer}" +
            ".rt-btn:hover{background:var(--u-line,#e5e7eb)}" +
            ".rt-btn.on{background:var(--u-p,#4f46e5);color:#fff}" +
            ".rt-sep{width:1px;height:18px;margin:0 4px;background:var(--u-line,#d1d5db)}" +
            ".rt-ed{padding:10px 12px;outline:none;line-height:1.6;color:var(--u-text,#0f172a);overflow-wrap:anywhere}" +
            ".rt-ed:empty:before{content:attr(data-ph);color:var(--u-mute,#94a3b8)}" +
            ".rt-ed p{margin:0 0 .7em}.rt-ed p:last-child{margin-bottom:0}" +
            ".rt-ed h3{font-size:1.1em;font-weight:800;margin:.4em 0 .5em}" +
            ".rt-ed ul,.rt-ed ol{margin:0 0 .7em;padding-left:1.4em}" +
            ".rt-ed a{color:var(--accent,#4f46e5);text-decoration:underline}" +
            ".rt-lines .rt-ed{white-space:pre-wrap;font-size:13.5px}";
        var st = document.createElement("style");
        st.id = "rt-css";
        st.textContent = css;
        document.head.appendChild(st);
    }

    function start() {
        if (!document.querySelector("textarea[data-rich]") && !document.querySelector("template")) return;
        try { document.execCommand("defaultParagraphSeparator", false, "p"); } catch (e) {}
        try { document.execCommand("styleWithCSS", false, false); } catch (e) {}
        injectCss();
        enhanceAll(document);
        // Repeater rows (cards) added later from a <template>
        new MutationObserver(function (list) {
            list.forEach(function (m) {
                m.addedNodes.forEach(function (n) { if (n.nodeType === 1) enhanceAll(n); });
            });
        }).observe(document.body, { childList: true, subtree: true });
    }

    document.readyState !== "loading" ? start() : document.addEventListener("DOMContentLoaded", start);
})();
