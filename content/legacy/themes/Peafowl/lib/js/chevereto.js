/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

CHV = {
    obj: {},
    fn: {},
    str: {},
};

if (window.opener) {
    CHV.obj.opener = {
        uploadPlugin: {},
    }
    if (window.name) {
        CHV.obj.opener.uploadPlugin[window.name] = {
            autoInsert: false,
            autoClose: true,
        };
    }
}

CHV.fn.ctaButtons = {
    selectors: {
        container: "[data-contains=cta-album]",
    },
    render: function(html="") {
        $(this.selectors.container).each(function() {
            $(this).html(html);
        });
    }
}
CHV.fn.ctaForm = {
    enable: 0,
    array: [],
    selectors: {
        root: "#cta-form",
        rows: "#cta-rows",
        enable: "#cta-enable",
        template: "#cta-row-template",
        combo: "#cta-combo",
        row: ".cta-row"
    },
    update: function($atElement) {
        let pos = this.getPos($atElement);
        let key = $atElement.attr("name").match(/cta-(.*)?_\d+/)[1]
        this.array[pos-1][key] = $atElement.val();
    },
    add: function(label="", icon="", href="") {
        this.array.push(this.getRowObject(label, icon, href));
        this.render();
    },
    insert: function($atElement) {
        let pos = this.getPos($atElement);
        this.array.splice(pos, 0, this.getRowObject());
        this.render();
    },
    remove: function($atElement) {
        let pos = this.getPos($atElement);
        this.array.splice(pos-1, 1);
        this.render();
    },
    getRowObject: function(label="", icon="", href="") {
        return {
            "label": label,
            "icon": icon,
            "href": href
        }
    },
    getIconClass: function(icon) {
        if(!/\s/g.test(icon)) {
            return "fa-solid fa-" + icon;
        }

        return icon;
    },
    getRow: function($element) {
        return $element.closest(this.selectors.row);
    },
    getPos: function($element) {
        return this.getRow($element).data("pos");
    },
    getTemplateHtml: function() {
        return $(this.selectors.template).html();
    },
    getRowHtml: function(pos, data) {
        return this.getTemplateHtml()
            .replaceAll(/%pos%/g, pos)
            .replaceAll(/%label%/g, data.label)
            .replaceAll(/%href%/g, data.href)
            .replaceAll(/%icon%/g, data.icon)
            .replaceAll(
                /%iconClass%/g,
                this.getIconClass(data.icon)
            );
    },
    render: function() {
        let $ctaForm = $(this.selectors.root);
        let $ctaRows = $ctaForm.find(this.selectors.rows);
        let $this = this;
        this.destroy();
        $.each(this.array, function(index, data) {
            $ctaRows.append($this.getRowHtml(index+1, data));
        });
        this.setEnable(this.enable);
        $ctaRows.sortable({
            cursor: "grabbing",
            axis: "y",
            update: function() {
                let array = [];
                $(this).find($this.selectors.row).each(function() {
                    let pos = $this.getPos($(this));
                    array.push($this.array[pos-1]);
                });
                $this.array = array;
                $this.render();
            }
        });
    },
    setEnable: function(integer) {
        let $ctaRows = $(this.selectors.rows, this.selectors.root);
        this.enable = integer;
        let enable = this.enable === 1;
        $('input[data-required]', $ctaRows).each(function() {
            $(this).attr("required", enable);
        });
    },
    destroy: function() {
        let $ctaForm = $(this.selectors.root);
        let $ctaRows = $ctaForm.find(this.selectors.rows);
        try {
            $ctaRows.sortable("destroy");
        } catch(e) {}
        $ctaRows.empty();
    }
}

CHV.fn.album = {
    showEmbedCodes: function () {
        var $loading = $(".content-listing-loading", "#tab-embeds");
        if (!$loading.exists()) {
            return;
        }
        var $embed_codes = $("#embed-codes");
        $.ajax({
            url: PF.obj.config.json_api,
            type: "POST",
            dataType: "json",
            data: {
                action: "get-album-contents",
                albumid: CHV.obj.resource.id,
                csrf_token: PF.obj.config.csrf_token
            },
            cache: false,
        }).always(function (XHR) {
            PF.fn.loading.destroy($loading);
            if (XHR.status_code == 200) {
                CHV.fn.fillEmbedCodes(XHR.contents, "#tab-embeds", "val", true);
                $("#tab-embeds").addClass("visible");
                $embed_codes.removeClass("soft-hidden");
            }
        });
    },
}

CHV.fn.modal = {
    getTemplateWithPreview: function (selector, $target) {
        var template = $(selector).html();
        var div = $("<div/>");
        var html = '';
        var $playing = $target.find('.list-item-gif-playing img:not(.list-item-gif-poster)');
        var $image = $playing.exists() ? $playing : $target.find('.image-container img');
        var src = $image.attr('src');
        var playButton = $target.find('[data-action=load-image]').exists()
            ? '<div class="list-item-play-gif" data-action="load-image" data-list-item="[data-type=\''
                + $target.attr('data-type')
                + '\'][data-id=\''
                + $target.attr('data-id')
                + '\']"><div></div><span></span><i></i></div>'
            : '';
        if (typeof src !== typeof undefined) {
            html += '<a class="position-relative display-inline-block" href="'
                + $target.attr('data-url-short')
                + '" target="_blank"><img class="canvas checkered-background" src="'
                + src
                + '" />'
                + playButton
                + '</a>';
        }
        div.html(template).find('.image-preview').html(html);

        return div.html();
    },
    getTemplateWithPreviews: function (selector, $targets, limit = 50) {
        var template = $(selector).html();
        var div = $("<div/>");
        var html = '';
        var counter = 0;
        $targets.each(function () {
            if (counter >= limit) {
                return false;
            }
            html += '<a class="image-preview-container checkered-background" href="' + $(this).attr('data-url-short') + '" target="_blank">';
            var src = $(this).find('.image-container img');
            if (src.exists()) {
                html += '<canvas width="160" height="160" class="thumb" style="background-image: url(' + src.attr("src") + ');" />';
            } else {
                html += '<canvas width="160" height="160" class="thumb" />';
                html += '<span class="empty icon fas fa-inbox"></span>';
            }
            html += '</a>';
            counter++;
        });
        div.html(template).find('.image-preview').html(html);

        return div.html();
    }
}

CHV.fn.syncThemeColor = function () {
    var id = "viewer-theme-color";
    var isShown = $("body").hasClass("--viewer-shown")
        || $("html").hasClass("--slideshow-shown");
    if (!isShown) {
        $("#" + id).remove();
        return;
    }
    if (!$("#" + id).exists()) {
        $("head").prepend('<meta id="' + id + '" name="theme-color" content="#000000">');
    }
};

CHV.fn.media = {
    load: function (src, ready) {
        var img = new Image();
        img.src = src;
        img.decode().then(function () {
            ready(src);
        }, function () {});
        return img;
    },
    cancel: function (el) {
        if (!el) {
            return;
        }
        if (el.tagName === "VIDEO") {
            el.pause();
            el.removeAttribute("src");
            el.load();
            return;
        }
        el.src = "";
    },
    // Keeps the display image (poster on videos) of the given objects at hand
    preloader: function () {
        var images = {};
        var token = 0;
        var keep = function (urls) {
            $.each(Object.keys(images), function (i, url) {
                if (urls.indexOf(url) === -1) {
                    CHV.fn.media.cancel(images[url]);
                    delete images[url];
                }
            });
        };
        return {
            // Call it once el is in place, so it takes over its own ongoing preload
            preload: function (el, objects) {
                var current = ++token;
                var urls = [];
                $.each(objects, function (i, object) {
                    if (object && object.display && object.display.url) {
                        urls.push(object.display.url);
                    }
                });
                keep(urls);
                var fetch = function () {
                    if (current !== token) {
                        return;
                    }
                    $.each(urls, function (i, url) {
                        if (!(url in images)) {
                            images[url] = CHV.fn.media.load(url, function () {});
                        }
                    });
                };
                // Don't compete with the media being shown
                if (!el || el.tagName !== "IMG" || el.complete) {
                    fetch();
                    return;
                }
                el.addEventListener("load", fetch, { once: true });
                el.addEventListener("error", fetch, { once: true });
            },
            clear: function () {
                token++;
                keep([]);
            },
        };
    },
};

CHV.fn.listingViewer = {
    selectors: {
        bodyShown: ".--viewer-shown",
        content: ".viewer-content",
        template: "#viewer-template",
        root: ".viewer",
        rootShow: ".viewer--show",
        rootHide: ".viewer--hide",
        rootZero: ".viewer--zero",
        rootNavPrev: ".viewer--nav-prev",
        rootNavNext: ".viewer--nav-next",
        rootSwiping: ".viewer--swiping",
        rootSwipeSettle: ".viewer--swipe-settle",
        rootDragging: ".viewer--dragging",
        src: ".viewer-src:not(.viewer-src--peek)",
        peek: ".viewer-content--peek",
        tools: ".viewer-tools",
        loader: ".viewer-loader",
        owner: ".viewer-owner",
        ownerGuest: ".viewer-owner--guest",
        ownerUser: ".viewer-owner--user",
        inputMap: ".viewer-kb-input",
    },
    keys: {
        "ArrowLeft": "prev",
        "ArrowRight": "next",
        "Delete": "delete",
        "Escape": "close",
        "KeyA": "create-album",
        "KeyE": "edit",
        "KeyF": "flag",
        "KeyL": "like",
        "KeyM": "move",
        "KeyO": "approve",
        "KeyS": "share",
        "KeyW": "zoom",
        "Period": "select",
    },
    keymap: {
        "create-album": ["A", PF.fn._s("Create album")],
        approve: ["O", PF.fn._s("Approve")],
        close: ["Esc", PF.fn._s("Close")],
        delete: ["Del", PF.fn._s("Delete")],
        edit: ["E", PF.fn._s("Edit")],
        flag: ["F", PF.fn._s("Toggle flag")],
        like: ["L", PF.fn._s("Like")],
        move: ["M", PF.fn._s("Move")],
        next: ["►", PF.fn._s("Next")],
        prev: ["◄", PF.fn._s("Previous")],
        select: [".", PF.fn._s("Toggle select")],
        share: ["S", PF.fn._s("Share")],
        zoom: ["W", PF.fn._s("Zoom")],
    },
    loading: null,
    idleTimer: 0,
    transition: null,
    swipe: null,
    swipeDuration: 250,
    pendingImage: null,
    preloader: CHV.fn.media.preloader(),
    $item: null,
    show: function () {
        var _this = this;
        var paramsHidden = PF.fn.parseQueryString(this.$item.closest(PF.obj.listing.selectors.content_listing_visible).data("params-hidden"));
        this.getEl("root")
            .removeClass(this.selectors.rootHide.substring(1))
            .addClass(this.selectors.rootShow.substring(1));
        $("body").addClass(this.selectors.bodyShown.substring(1));
        CHV.fn.syncThemeColor();
        var hammertime = new Hammer.Manager(this.getEl("root").get(0), {
            recognizers: [
                [Hammer.Pan, { direction: Hammer.DIRECTION_ALL, threshold: 10 }],
            ],
        });
        hammertime.on("panstart", function (e) {
            _this.swipeStart(e);
        });
        hammertime.on("panmove", function (e) {
            _this.swipeMove(e);
        });
        hammertime.on("panend pancancel", function (e) {
            _this.swipeEnd(e);
        });
        this.getEl("root")[
            (PF.fn.isDevice(["phone", "phablet"]) ?
                "add" :
                "remove"
            ) + "Class"]("--over");
    },
    getItem: function () {
        return this.$item;
    },
    getEl: function (sel) {
        var context =
            sel.startsWith("template") || sel.startsWith("root") ?
                false :
                this.selectors.root;
        return context ? $(this.selectors[sel], context) : $(this.selectors[sel]);
    },
    getObject: function (fresh) {
        if (fresh || typeof this.object == typeof undefined) {
            var json = decodeURIComponent(this.getItem().attr("data-object"));
            this.object = (JSON && JSON.parse(json)) || $.parseJSON(json);
        }
        return this.object;
    },
    placeholderSizing: function (eSrc) {
        if (!this.getEl("root").exists()) return;
        var vW = Math.max(
            document.documentElement.clientWidth,
            window.innerWidth || 0
        );
        var vH = Math.max(
            document.documentElement.clientHeight,
            window.innerHeight || 0
        );
        var vR = vW / vH;
        eSrc = eSrc || this.getEl("src")[0];
        var eW = eSrc.getAttribute("width");
        var eH = eSrc.getAttribute("height");
        var eR = eW / eH;
        var c = vR < eR;
        eSrc.classList.remove("--width-auto", "--height-auto");
        eSrc.classList.add("--" + (c ? "height" : "width") + "-auto");
    },
    filler: function (isOpened, deferLoad) {
        var _this = this;
        var $viewer = this.getEl("root");
        if (isOpened) {
            this.cancelLoad();
            var $parsed = this.getParsedTemplate();
            $viewer.html($parsed.html());
        }
        $viewer[(this.getItem().hasClass("selected") ? "add" : "remove") + "Class"](
            "selected"
        );
        var navActions = ["prev", "next"];
        $.each(navActions, function (i, v) {
            var navSelector =
                _this.selectors[
                "rootNav" + (v.charAt(0).toUpperCase() + v.slice(1).toLowerCase())
                ];
            var action =
                $(PF.obj.listing.selectors.content_listing_pagination + ":visible")
                    .length > 0 ?
                    "add" :
                    _this.getItem()[v]().exists() ?
                        "add" :
                        "remove";
            $viewer[action + "Class"](navSelector.substring(1));
        });
        $.each(this.getItem().get(0).attributes, function (i, attr) {
            if (!attr.name.startsWith("data-")) return true;
            $viewer.attr(attr.name, attr.value);
        });
        $viewer.attr("data-has-owner", typeof this.object.user == typeof undefined ? "0" : "1");
        var $tools = this.getItem().find(".list-item-image-tools[data-action='list-tools']");
        this.getEl("tools").append($tools.html());
        let $this = this;
        this.getEl("tools").find(".list-tool[data-action]").each(function() {
            $(this).attr("title", $(this).attr("title") + " ("+$this.keymap[$(this).attr("data-action")][0]+")");
        });
        this.placeholderSizing();
        if (!deferLoad) {
            this.trickyLoad();
        }
    },
    zoom: function () {
        this.getEl("root").attr("data-cover", this.getEl("root").attr("data-cover") == "1" ? "0" : "1");
    },
    remove: function () {
        this.cancelLoad();
        this.preloader.clear();
        this.swipeReset();
        this.getEl("root").remove();
    },
    preload: function (direction) {
        var $item = this.getItem();
        var getObject = CHV.fn.slideshow.getObject;
        this.preloader.preload(this.getEl("src").last().get(0), [
            getObject($item[direction]()),
            getObject($item[direction === "next" ? "prev" : "next"]()),
        ]);
    },
    cancelLoad: function () {
        CHV.fn.media.cancel(this.pendingImage);
        this.pendingImage = null;
        this.getEl("src").each(function () {
            CHV.fn.media.cancel(this);
        });
    },
    getParsedTemplate: function () {
        var object = this.getObject(true);
        PF.fn.setMediaSessionMetadata(object);
        var template = this.getEl("template").html();
        var matches = template.match(/%(\S+)%/g);
        if (matches) {
            $.each(matches, function (i, v) {
                var handle = v.slice(1, -1).split(".");
                var value = false;
                handle.map(function (k) {
                    var aux = value === false ? object : value;
                    if (typeof aux === "object" && k in aux) {
                        value = aux[k];
                    }
                });
                var regex = new RegExp(v, "g");
                value = typeof value == typeof undefined ? "" : value;
                template = template.replace(regex, value);
            });
        }
        var $template = $(template);
        var $userMeta = $template.find('.viewer-owner--user');
        var $find = $userMeta.find('.user-image:not(.default-user-image)');
        if($find.attr('src') !== '') {
            $find = $userMeta.find('.user-image.default-user-image');
        }
        $find.remove();
        return $template;
    },
    insertEl: function () {
        var $html = this.getParsedTemplate();
        this.getEl("rootZero").remove();
        $html.appendTo("body");
    },
    toggleIdle: function (idle, refresh) {
        var _this = this;
        var refresh = typeof refresh == typeof undefined ? true : refresh;
        $("html")[(idle ? "add" : "remove") + "Class"]("--idle");
        if (!idle) {
            clearTimeout(_this.idleTimer);
            if (refresh) {
                _this.idleTimer = setTimeout(function () {
                    var $fs = $(".fullscreen");
                    var $el = _this.getEl("root");
                    _this.toggleIdle($el.length > 0 && $fs.length == 0);
                }, 5000);
            }
        }
    },
    open: function ($item) {
        if (!$item.exists()) {
            this.getEl("rootZero").remove();
            return;
        }
        var _this = this;
        var render = function (deferLoad) {
            _this.setItem($item);
            _this.insertEl();
            _this.filler(false, deferLoad);
            _this.preload("next");
            _this.show();
            _this.toggleIdle(false); // init idler
            _this.getEl("root").on("mousemove mouseout", function () {
                _this.toggleIdle(false);
            });
        };
        if (!this.canTransition()) {
            render(false);
            return;
        }
        var $thumb = this.getTransitionThumb($item);
        var src = null;
        if ($thumb !== null) {
            $thumb.css("view-transition-name", "viewer-media");
            $item.addClass("--viewer-transition-item");
        }
        $("html").addClass("--viewer-transition");
        var transition = document.startViewTransition(function () {
            if ($thumb !== null) {
                $thumb.css("view-transition-name", "");
                $item.removeClass("--viewer-transition-item");
            }
            render(true);
            if ($thumb !== null) {
                src = _this.fitTransitionSrc();
            }
        });
        this.transition = transition;
        transition.finished.finally(function () {
            if (_this.transition !== transition) {
                return; // Superseded by close, which keeps src fitted for its snapshot
            }
            _this.transition = null;
            $("html").removeClass("--viewer-transition --viewer-transition-close --viewer-transition-video");
            _this.unfitTransitionSrc(src);
            if (_this.getItem() === $item && _this.getEl("root").exists()) {
                _this.trickyLoad();
            }
        });
    },
    setItem: function ($item) {
        this.$item = $item;
    },
    trickyLoad: function () {
        if (this.object.file.url == this.object.display.url) {
            return;
        }
        var $display = this.getEl("src").first();
        if ($display.attr("data-media") != "video") {
            // Swap in the original once decoded, a cached big original
            // inserted right away holds the frame until its decode ends
            CHV.fn.media.cancel(this.pendingImage);
            this.pendingImage = CHV.fn.media.load(this.object.file.url, function (src) {
                if (!$.contains(document, $display.get(0))) {
                    return; // Browsed away
                }
                $display.clone().attr("src", src).insertBefore($display);
                $display.remove();
            });
            return;
        }
        var srcHtml = $display.parent().html();
        var $src = $(srcHtml).attr("src", this.object.file.url);
        $src.insertBefore($display);
        var mediaTarget = $src.eq(0);
        var $video = $('<video draggable="false" class="viewer-src no-select animate" autoplay controls loop playsinline src="'+this.object.file.url+'" poster="'+this.object.display.url+'"></video>');
        mediaTarget.replaceWith($video);
        var $poster = $src.next();
        // Poster img stays on top until the video has a frame, then fades out
        // (also on error or when it takes too long, it must not hide the player)
        var revealTimer;
        var reveal = function () {
            clearTimeout(revealTimer);
            $video.off("loadeddata error", reveal);
            $poster.css("opacity", 0);
            setTimeout(function() {
                $poster.remove();
            }, 200);
        };
        if ($video.get(0).readyState >= 2) {
            reveal();
        } else {
            $video.on("loadeddata error", reveal);
            revealTimer = setTimeout(reveal, 1000);
        }
    },
    getStickyOffset: function () {
        var offset = 0;
        $(".top-bar, .follow-scroll").filter(":visible").each(function () {
            var position = $(this).css("position");
            if (position !== "sticky" && position !== "fixed") {
                return;
            }
            var top = parseFloat($(this).css("top")) || 0;
            offset = Math.max(offset, top + $(this).outerHeight());
        });
        return offset;
    },
    isInViewport: function ($item, stickyOffset) {
        var rect = $item[0].getBoundingClientRect();
        var viewportHeight = window.innerHeight || document.documentElement.clientHeight;
        if (rect.top < stickyOffset) {
            return false;
        }
        if (rect.height > viewportHeight - stickyOffset) {
            return rect.top < viewportHeight;
        }
        return rect.bottom <= viewportHeight;
    },
    canTransition: function () {
        return typeof document.startViewTransition === "function"
            && !window.matchMedia("(prefers-reduced-motion: reduce)").matches;
    },
    getTransitionThumb: function ($item) {
        if ($item === null) {
            return null;
        }
        var $thumb = $item.find(".image-container").first();
        return $thumb.exists() ? $thumb : null;
    },
    fitTransitionSrc: function (el, object) {
        el = el || this.getEl("src").last().get(0);
        object = object || this.object;
        if (!el || (el.tagName !== "IMG" && el.tagName !== "VIDEO")) {
            return null;
        }
        var isVideo = el.tagName === "VIDEO";
        el.style.transition = "none";
        var w = isVideo ? el.videoWidth : (parseFloat(el.getAttribute("width")) || el.naturalWidth);
        var h = isVideo ? el.videoHeight : (parseFloat(el.getAttribute("height")) || el.naturalHeight);
        w = w || parseFloat(object.width);
        h = h || parseFloat(object.height);
        var rect = el.getBoundingClientRect();
        var zoom = this.swipe !== null ? this.swipe.zoom : 1;
        var style = window.getComputedStyle(el);
        var padTop = parseFloat(style.paddingTop) || 0;
        var padBottom = parseFloat(style.paddingBottom) || 0;
        var padX = (parseFloat(style.paddingLeft) || 0) + (parseFloat(style.paddingRight) || 0);
        var boxW = rect.width / zoom - padX;
        var boxH = rect.height / zoom - padTop - padBottom;
        if (padTop || padBottom || padX) {
            // Snapshot only the media, keeping it where the padded box renders it
            el.style.padding = "0";
            el.style.marginTop = (padTop - padBottom) / 2 + "px";
        }
        if (w && h && boxW > 0 && boxH > 0) {
            var scale = Math.min(boxW / w, boxH / h);
            el.style.width = w * scale + "px";
            el.style.height = h * scale + "px";
        }
        if (isVideo && el.hasAttribute("controls")) {
            el.removeAttribute("controls");
            el.setAttribute("data-transition-controls", "1");
        }
        el.style.viewTransitionName = "viewer-media";
        return el;
    },
    unfitTransitionSrc: function (el) {
        if (el === null) {
            return;
        }
        if (el.hasAttribute("data-transition-controls")) {
            el.removeAttribute("data-transition-controls");
            el.setAttribute("controls", "");
        }
        el.style.width = "";
        el.style.height = "";
        el.style.padding = "";
        el.style.marginTop = "";
        el.style.viewTransitionName = "";
        el.offsetWidth; // flush the reset before transitions return
        el.style.transition = "";
    },
    canSwipeCommit: function (direction) {
        if (this.getItem()[direction]().exists()) {
            return true;
        }
        return !!$(
            "[data-pagination=" + direction + "]",
            PF.obj.listing.selectors.content_listing_pagination + ":visible"
        ).attr("href");
    },
    getSwipePeek: function (direction) {
        var $item = this.getItem()[direction]();
        if (!$item.exists() || !$item.attr("data-object")) {
            return null;
        }
        var object;
        try {
            object = JSON.parse(decodeURIComponent($item.attr("data-object")));
        } catch (e) {
            return null;
        }
        if (!object.display || !object.display.url) {
            return null;
        }
        var $src = $('<img draggable="false" class="viewer-src viewer-src--peek no-select" alt="">').attr({
            src: object.display.url,
            width: object.width,
            height: object.height,
            "data-media": object.type,
        });
        this.placeholderSizing($src.get(0));
        return $('<div class="viewer-content viewer-content--peek no-select" aria-hidden="true"></div>').append($src);
    },
    swipeStart: function (e) {
        if (this.swipe !== null && this.swipe.closing) {
            return;
        }
        if (this.swipe !== null && this.swipe.commit) {
            // Chained swipe: land the pending one now
            this.browse(this.swipe.commit);
        }
        this.swipeReset();
        if (e.pointerType === "mouse"
            || this.transition !== null
            || (window.visualViewport && window.visualViewport.scale > 1.01)
            || $(e.target).closest(".viewer-tools, .viewer-top, .viewer-foot, .list-item-image-tools, #image-viewer-360").exists()
        ) {
            return;
        }
        var $content = this.getEl("content").not(this.selectors.peek).first();
        var startY = e.center.y - e.deltaY;
        if ($content.find("video[controls]").exists() && startY > window.innerHeight - 80) {
            return; // Video controls bar
        }
        var isVertical = Math.abs(e.deltaY) > Math.abs(e.deltaX);
        if (isVertical && e.deltaY < 0) {
            return;
        }
        var _this = this;
        var width = this.getEl("root").width();
        var swipe = {
            isVertical: isVertical,
            width: width,
            height: this.getEl("root").height(),
            offset: 0,
            zoom: 1,
            closing: false,
            commit: null,
            timer: 0,
            $content: $content,
            peeks: {},
        };
        $.each(isVertical ? {} : { prev: -1, next: 1 }, function (direction, side) {
            var $peek = _this.getSwipePeek(direction);
            if ($peek !== null) {
                $peek
                    .css("transform", "translateX(" + side * width + "px)")
                    .insertAfter($content);
                swipe.peeks[direction] = $peek;
            }
        });
        this.swipe = swipe;
        this.getEl("root")
            .addClass(this.selectors.rootSwiping.substring(1))
            .toggleClass(this.selectors.rootDragging.substring(1), isVertical);
        this.swipeMove(e);
    },
    swipeMove: function (e) {
        var swipe = this.swipe;
        if (swipe === null || swipe.timer || swipe.closing) {
            return;
        }
        if (swipe.isVertical) {
            swipe.offset = Math.max(0, e.deltaY);
            this.dragRender(e.deltaX, swipe.offset);
            return;
        }
        var direction = e.deltaX < 0 ? "next" : "prev";
        // Rubber band where there is nothing to reveal
        swipe.offset = direction in swipe.peeks ? e.deltaX : e.deltaX * 0.3;
        this.swipeRender(swipe.offset);
    },
    swipeRender: function (offset) {
        var swipe = this.swipe;
        swipe.$content.css("transform", "translateX(" + offset + "px)");
        $.each(swipe.peeks, function (direction, $peek) {
            var side = direction === "next" ? 1 : -1;
            $peek.css("transform", "translateX(" + (side * swipe.width + offset) + "px)");
        });
    },
    dragRender: function (x, y) {
        var swipe = this.swipe;
        swipe.zoom = 1 - Math.min(1, y / swipe.height) * 0.4;
        swipe.$content.css("transform", "translate(" + x + "px, " + y + "px) scale(" + swipe.zoom + ")");
    },
    dragEnd: function (e) {
        var _this = this;
        var swipe = this.swipe;
        var velocity = e.velocityY;
        swipe.closing = e.type === "panend"
            && swipe.offset > 0
            && velocity > -0.3
            && (swipe.offset > swipe.height * 0.15 || velocity > 0.3);
        if (swipe.closing) {
            this.close();
            return;
        }
        if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
            this.swipeReset();
            return;
        }
        this.getEl("root")
            .removeClass(this.selectors.rootDragging.substring(1))
            .addClass(this.selectors.rootSwipeSettle.substring(1));
        this.dragRender(0, 0);
        swipe.timer = setTimeout(function () {
            if (_this.swipe === swipe) {
                _this.swipeReset();
            }
        }, this.swipeDuration);
    },
    swipeEnd: function (e) {
        var swipe = this.swipe;
        if (swipe === null || swipe.timer || swipe.closing) {
            return;
        }
        if (swipe.isVertical) {
            this.dragEnd(e);
            return;
        }
        var _this = this;
        var direction = swipe.offset < 0 ? "next" : "prev";
        var velocity = e.velocityX;
        var flick = Math.abs(velocity) > 0.3 && (velocity < 0) === (direction === "next");
        var commit = e.type === "panend"
            && swipe.offset !== 0
            && this.canSwipeCommit(direction)
            && (Math.abs(swipe.offset) > swipe.width * 0.25 || flick);
        var duration = window.matchMedia("(prefers-reduced-motion: reduce)").matches
            ? 0
            : this.swipeDuration;
        if (commit && !(direction in swipe.peeks)) {
            // Edge with pagination: browse navigates to the other page
            this.browse(direction);
            return;
        }
        if (duration === 0) {
            if (commit) {
                this.browse(direction);
            } else {
                this.swipeReset();
            }
            return;
        }
        this.getEl("root").addClass(this.selectors.rootSwipeSettle.substring(1));
        if (commit) {
            swipe.commit = direction;
            this.swipeRender((direction === "next" ? -1 : 1) * swipe.width);
        } else {
            this.swipeRender(0);
        }
        swipe.timer = setTimeout(function () {
            if (_this.swipe !== swipe) {
                return;
            }
            if (commit) {
                _this.browse(direction);
            } else {
                _this.swipeReset();
            }
        }, duration);
    },
    swipeReset: function () {
        var swipe = this.swipe;
        if (swipe === null) {
            return;
        }
        this.swipe = null;
        clearTimeout(swipe.timer);
        $.each(swipe.peeks, function (direction, $peek) {
            $peek.remove();
        });
        swipe.$content.css("transform", "");
        this.getEl("root").removeClass([
            this.selectors.rootSwiping.substring(1),
            this.selectors.rootSwipeSettle.substring(1),
            this.selectors.rootDragging.substring(1),
        ].join(" "));
    },
    scrollToItem: function ($item) {
        if ($item === null || !$item.exists()) {
            return;
        }
        var stickyOffset = this.getStickyOffset();
        if (!this.isInViewport($item, stickyOffset)) {
            $(window).scrollTop($item.offset().top - stickyOffset);
        }
    },
    // Zooms the media (el) out to its listing item, remove must take the covering layer away
    zoomOut: function ($item, el, object, remove) {
        var _this = this;
        var $thumb = this.getTransitionThumb($item);
        var src = $thumb !== null ? this.fitTransitionSrc(el, object) : null;
        $("html")
            .attr("data-scroll-lock", "1")
            .addClass("--viewer-transition --viewer-transition-close")
            .toggleClass("--viewer-transition-video", $item.attr("data-media") === "video");
        var transition = document.startViewTransition(function () {
            remove();
            _this.scrollToItem($item);
            if (src !== null) {
                $thumb.css("view-transition-name", "viewer-media");
                $item.addClass("--viewer-transition-item");
            }
        });
        this.transition = transition;
        transition.finished.finally(function () {
            if (_this.transition === transition) {
                _this.transition = null;
                $("html").removeClass("--viewer-transition --viewer-transition-close --viewer-transition-video");
            }
            if ($thumb !== null) {
                $thumb.css("view-transition-name", "");
                $item.removeClass("--viewer-transition-item");
            }
            $("html").removeAttr("data-scroll-lock");
        });
    },
    close: function (instant) {
        var _this = this;
        if (this.swipe !== null && !this.swipe.closing) {
            this.swipeReset();
        }
        var $item = this.getItem();
        var bodyShownClass = this.selectors.bodyShown.substring(1);
        $("html").attr("data-scroll-lock", "1");
        if ($item !== null && !instant && this.canTransition()) {
            this.zoomOut($item, null, null, function () {
                _this.remove();
                $("body").removeClass(bodyShownClass);
                CHV.fn.syncThemeColor();
                _this.toggleIdle(false, false);
            });
            return;
        }
        $(this.selectors.root)
            .removeClass(this.selectors.rootShow.substring(1))
            .addClass(this.selectors.rootHide.substring(1));
        $("body").removeClass(bodyShownClass);
        CHV.fn.syncThemeColor();
        this.toggleIdle(false, false);
        this.scrollToItem($item);
        setTimeout(function () {
            _this.remove();
        }, 250);
        setTimeout(function () {
            $("html").removeAttr("data-scroll-lock");
        }, 300);
    },
    browse: function (direction) {
        this.swipeReset();
        var $item = this.getItem()[direction]();
        if (!$item.exists()) {
            var $pagination = $(
                "[data-pagination=" + direction + "]",
                PF.obj.listing.selectors.content_listing_pagination + ":visible"
            );
            var href = $pagination.attr("href");
            if (!href) return;
            window.location.href = href + "&viewer=" + direction;
            return;
        }
        this.setItem($item);
        this.filler(true);
        this.preload(direction);
        var $loadMore = $(PF.obj.listing.selectors.content_listing_visible).find(
            "[data-action=load-more]"
        );
        var padding = $item[direction + "All"]().length;
        if (
            $loadMore.length > 0 &&
            padding <= 5 &&
            !PF.obj.listing.calling &&
            direction == "next"
        ) {
            $loadMore.trigger("click");
        }
    },
    prev: function () {
        this.browse("prev");
    },
    next: function () {
        this.browse("next");
    },
};

CHV.fn.slideshow = {
    interval: 5000,
    selectors: {
        template: "#slideshow-template",
        stage: ".slideshow-stage",
        progress: ".slideshow-progress",
        title: "[data-content=slideshow-title]",
        timeline: ".slideshow-timeline-track",
        timelineFill: ".slideshow-timeline-fill",
        elapsed: "[data-content=slideshow-elapsed]",
        duration: "[data-content=slideshow-duration]",
    },
    $root: null,
    $listing: null,
    $item: null,
    hammer: null,
    paused: false,
    muted: true,
    closing: false,
    // Viewport size before going fullscreen
    windowed: null,
    storageKey: "slideshowMuted",
    settingsKey: "slideshowSettings",
    transition: "slide",
    // Transition in use, differs from the setting when it is random
    effect: "",
    effects: [],
    // Automatic playback only, manual navigation always follows the listing order
    direction: "forward",
    seen: [],
    $shuffled: null,
    positions: {},
    timer: 0,
    idleTimer: 0,
    frame: 0,
    seconds: -1,
    startedAt: 0,
    remaining: 0,
    waits: 0,
    token: 0,
    fullImage: null,
    preloader: CHV.fn.media.preloader(),
    isShown: function () {
        return this.$root !== null;
    },
    getItems: function () {
        return $(PF.obj.listing.selectors.list_item, this.$listing);
    },
    getObject: function ($item) {
        try {
            return JSON.parse(decodeURIComponent($item.attr("data-object")));
        } catch (e) {
            return null;
        }
    },
    start: function ($listing, direction, $item) {
        if (this.isShown()) {
            return;
        }
        this.$listing = $listing;
        var $items = this.getItems();
        if (!$items.exists()) {
            return;
        }
        this.$root = $($(this.selectors.template).html()).appendTo("body");
        this.paused = false;
        this.closing = false;
        this.windowed = null;
        this.waits = 0;
        this.seen = [];
        this.$shuffled = null;
        this.restoreMuted();
        this.restoreSettings();
        $("html").addClass("--slideshow-shown");
        CHV.fn.syncThemeColor();
        this.bind();
        this.requestFullscreen();
        this.wake();
        direction = direction || this.getAutoDirection();
        if ($item) {
            this.show($item, "next");
        } else if (direction === "prev") {
            this.show($items.last(), "prev");
        } else if (direction === "shuffle") {
            this.show(this.pickShuffled(), "next");
        } else {
            this.show($items.first(), "next");
        }
    },
    bind: function () {
        var _this = this;
        this.$root.on("click", "[data-slideshow]", function (e) {
            e.preventDefault();
            var action = $(this).attr("data-slideshow");
            if (action === "prev" || action === "next") {
                _this.go(action, false);
            } else if (action in _this) {
                _this[action]();
            }
        });
        this.$root.on("mousemove touchstart", function () {
            _this.wake();
        });
        this.$root.on("change", "[data-slideshow-setting]", function () {
            var value = $(this).val();
            switch ($(this).attr("data-slideshow-setting")) {
                case "interval":
                    _this.applyInterval(parseInt(value, 10));
                    break;
                case "direction":
                    _this.direction = value;
                    _this.preload();
                    break;
                case "transition":
                    _this.setTransition(value);
                    break;
            }
            _this.saveSettings();
        });
        // Settings stop pointerdown below, so any pointerdown here is outside of it
        this.$root.on("pointerdown", function () {
            if (_this.$root.hasClass("--settings")) {
                _this.toggleSettings(false);
            }
        });
        // Keep settings interactions away from Hammer swipe detection
        this.$root.find(".slideshow-settings").on("pointerdown touchstart mousedown", function (e) {
            e.stopPropagation();
        });
        $(document).on("keydown.slideshow", function (e) {
            var isSettingsEscape = e.originalEvent.code === "Escape"
                && $(e.target).closest(".slideshow-settings").exists();
            if (($(e.target).is(":input") && !isSettingsEscape) || e.ctrlKey || e.metaKey || e.altKey) {
                return;
            }
            var keys = {
                ArrowLeft: function () { _this.go("prev", false); },
                ArrowRight: function () { _this.go("next", false); },
                Space: function () { _this.toggle(); },
                KeyM: function () { _this.toggleMute(); },
                Escape: function () {
                    if (_this.$root.hasClass("--settings")) {
                        _this.toggleSettings(false);
                    } else {
                        _this.close();
                    }
                },
            };
            var code = e.originalEvent.code;
            if (!(code in keys)) {
                return;
            }
            e.preventDefault();
            e.stopImmediatePropagation();
            keys[code]();
            _this.wake();
        });
        $(document).on("fullscreenchange.slideshow", function () {
            if (!document.fullscreenElement && _this.wasFullscreen) {
                _this.close();
                return;
            }
            _this.wasFullscreen = document.fullscreenElement === _this.$root.get(0);
            // Safari freezes the progress animation started during the fullscreen transition
            if (_this.$root.find(_this.selectors.progress).hasClass("--run")) {
                _this.runProgress();
            }
        });
        var $timeline = this.$root.find(this.selectors.timeline);
        // Keep timeline drags away from Hammer swipe detection
        $timeline.on("pointerdown touchstart mousedown", function (e) {
            e.stopPropagation();
        });
        $timeline.on("pointerdown", function (e) {
            this.setPointerCapture(e.originalEvent.pointerId);
            _this.seek(e.originalEvent.clientX);
        });
        $timeline.on("pointermove", function (e) {
            if (this.hasPointerCapture(e.originalEvent.pointerId)) {
                _this.seek(e.originalEvent.clientX);
            }
        });
        if (typeof Hammer !== "undefined") {
            this.hammer = new Hammer(this.$root.get(0));
            this.hammer.get("swipe").set({ direction: Hammer.DIRECTION_ALL });
            this.hammer.on("swipeleft swiperight", function (e) {
                _this.go(e.type === "swipeleft" ? "next" : "prev", false);
            });
            this.hammer.on("swipedown", function (e) {
                if (e.pointerType === "mouse"
                    || (window.visualViewport && window.visualViewport.scale > 1.01)
                ) {
                    return;
                }
                _this.close();
            });
        }
    },
    restoreMuted: function () {
        var stored = null;
        try {
            stored = localStorage.getItem(this.storageKey);
        } catch (e) {}
        this.setMuted(stored !== "0");
    },
    restoreSettings: function () {
        var stored = null;
        try {
            stored = JSON.parse(localStorage.getItem(this.settingsKey));
        } catch (e) {}
        var $selects = this.$root.find("[data-slideshow-setting]");
        if (stored !== null && typeof stored === "object") {
            // Values not offered as options keep the markup default
            $selects.each(function () {
                var value = stored[$(this).attr("data-slideshow-setting")];
                var isOption = $(this).find("option").filter(function () {
                    return this.value === value;
                }).exists();
                if (isOption) {
                    $(this).val(value);
                }
            });
        }
        this.interval = parseInt($selects.filter("[data-slideshow-setting=interval]").val(), 10);
        this.$root.get(0).style.setProperty("--slideshow-interval", this.interval + "ms");
        this.direction = $selects.filter("[data-slideshow-setting=direction]").val();
        this.setTransition($selects.filter("[data-slideshow-setting=transition]").val());
    },
    saveSettings: function () {
        var settings = {};
        this.$root.find("[data-slideshow-setting]").each(function () {
            settings[$(this).attr("data-slideshow-setting")] = $(this).val();
        });
        try {
            localStorage.setItem(this.settingsKey, JSON.stringify(settings));
        } catch (e) {}
    },
    applyInterval: function (interval) {
        var elapsed = this.interval - this.remaining
            + (this.startedAt ? Date.now() - this.startedAt : 0);
        this.interval = interval;
        this.$root.get(0).style.setProperty("--slideshow-interval", interval + "ms");
        // Loading (timer may be polling load-more) and videos keep their own flow
        if (this.$root.is(".--loading, .--video")) {
            this.remaining = interval;
            return;
        }
        this.stopTimer();
        this.remaining = Math.max(0, interval - elapsed);
        this.runProgress();
        if (!this.paused) {
            this.schedule(this.remaining);
        }
    },
    setTransition: function (transition) {
        this.transition = transition;
        if (transition === "random") {
            // Picked on each show
            this.effects = [];
            return;
        }
        this.setEffect(transition);
    },
    setEffect: function (effect) {
        this.effect = effect;
        this.$root
            .removeClass("--transition-fade --transition-slide --transition-parallax --transition-soft-wipe --transition-cube --transition-none")
            .addClass("--transition-" + effect);
    },
    // Uses every transition once per round, never the same twice in a row
    pickEffect: function () {
        var _this = this;
        if (!this.effects.length) {
            this.effects = this.$root.find("[data-slideshow-setting=transition] option").map(function () {
                return this.value;
            }).get().filter(function (value) {
                return value !== "random" && value !== "none";
            });
        }
        var candidates = this.effects.filter(function (value) {
            return value !== _this.effect;
        });
        var effect = candidates[Math.floor(Math.random() * candidates.length)];
        this.effects.splice(this.effects.indexOf(effect), 1);
        return effect;
    },
    toggleSettings: function (open) {
        if (typeof open !== "boolean") {
            open = !this.$root.hasClass("--settings");
        }
        this.$root.toggleClass("--settings", open);
        this.$root.find("[data-slideshow=toggleSettings]").attr("aria-expanded", open ? "true" : "false");
        this.wake();
    },
    setMuted: function (muted) {
        this.muted = muted;
        this.$root.toggleClass("--muted", muted);
        this.$root.find("video").prop("muted", muted);
    },
    toggleMute: function () {
        this.setMuted(!this.muted);
        try {
            localStorage.setItem(this.storageKey, this.muted ? "1" : "0");
        } catch (e) {}
        if (!this.muted && !this.paused) {
            this.playVideo(this.$root.find("video.--in").get(0));
        }
    },
    playVideo: function (video) {
        if (!video) {
            return;
        }
        var _this = this;
        var request = video.play();
        if (!request || !request.catch) {
            return;
        }
        request.catch(function (e) {
            // Autoplay with sound blocked, fall back to muted (not persisted)
            if (e.name === "NotAllowedError" && !video.muted && _this.isShown()) {
                _this.setMuted(true);
                video.play().catch(function () {});
            }
        });
    },
    seek: function (clientX) {
        var video = this.$root.find("video.--in").get(0);
        if (!video || !isFinite(video.duration)) {
            return;
        }
        var track = this.$root.find(this.selectors.timeline).get(0);
        var rect = track.getBoundingClientRect();
        var ratio = (clientX - rect.left) / rect.width;
        if (getComputedStyle(track).direction === "rtl") {
            ratio = 1 - ratio;
        }
        video.currentTime = Math.min(1, Math.max(0, ratio)) * video.duration;
        this.renderTimeline(video);
        this.wake();
    },
    trackTimeline: function (video, token) {
        var _this = this;
        var update = function () {
            if (token !== _this.token) {
                return;
            }
            _this.renderTimeline(video);
            _this.frame = requestAnimationFrame(update);
        };
        cancelAnimationFrame(this.frame);
        update();
    },
    renderTimeline: function (video) {
        var duration = video && isFinite(video.duration) ? video.duration : 0;
        var current = video ? video.currentTime : 0;
        var ratio = duration > 0 ? Math.min(1, current / duration) : 0;
        this.$root.find(this.selectors.timelineFill).get(0).style.width = ratio * 100 + "%";
        var seconds = Math.floor(current);
        if (seconds === this.seconds && video) {
            return;
        }
        this.seconds = video ? seconds : -1;
        this.$root.find(this.selectors.timeline).attr("aria-valuenow", Math.round(ratio * 100));
        this.$root.find(this.selectors.elapsed).text(video ? this.formatTime(current) : "");
        this.$root.find(this.selectors.duration).text(video ? this.formatTime(duration) : "");
    },
    formatTime: function (value) {
        value = Math.floor(value || 0);
        var hours = Math.floor(value / 3600);
        var minutes = Math.floor((value % 3600) / 60);
        var seconds = value % 60;
        var pad = function (n) {
            return (n < 10 ? "0" : "") + n;
        };
        return (hours ? hours + ":" + pad(minutes) : minutes) + ":" + pad(seconds);
    },
    requestFullscreen: function () {
        var el = this.$root.get(0);
        if (document.fullscreenElement || typeof el.requestFullscreen !== "function") {
            return;
        }
        var _this = this;
        this.windowed = { width: window.innerWidth, height: window.innerHeight };
        var request = el.requestFullscreen();
        if (!request || !request.catch) {
            return;
        }
        request.catch(function () {
            _this.$root.one("pointerdown", function (e) {
                if (!$(e.target).closest("[data-slideshow=close]").exists()) {
                    _this.requestFullscreen();
                }
            });
        });
    },
    wake: function () {
        if (!this.isShown()) {
            return;
        }
        var _this = this;
        this.$root.removeClass("--idle");
        clearTimeout(this.idleTimer);
        this.idleTimer = setTimeout(function () {
            if (_this.isShown() && !_this.$root.hasClass("--settings")) {
                _this.$root.addClass("--idle");
            }
        }, 3000);
    },
    show: function ($item, direction) {
        var _this = this;
        var object = this.getObject($item);
        if (object === null) {
            return;
        }
        PF.fn.setMediaSessionMetadata(object);
        this.savePosition();
        this.$item = $item;
        this.$shuffled = null;
        if (this.seen.indexOf($item.get(0)) === -1) {
            this.seen.push($item.get(0));
        }
        this.stopTimer();
        this.remaining = this.interval;
        var token = ++this.token;
        CHV.fn.media.cancel(this.fullImage);
        this.fullImage = null;
        var isVideo = object.type === "video";
        var $media = isVideo
            ? $('<video class="slideshow-media" playsinline></video>').prop("muted", this.muted)
            : $('<img class="slideshow-media" draggable="false" alt="">');
        $media
            .attr("src", isVideo ? object.file.url : object.display.url)
            .attr("data-direction", direction);
        if (isVideo) {
            $media.attr("poster", object.display.url);
            var position = this.positions[object.file.url];
            if (position) {
                $media.one("loadedmetadata", function () {
                    this.currentTime = position;
                });
            }
        }
        this.$root.removeClass("--loading").toggleClass("--video", isVideo);
        this.$root.find(this.selectors.progress).removeClass("--run");
        cancelAnimationFrame(this.frame);
        this.renderTimeline(null);
        // data-object values are HTML-encoded server side
        var decoder = document.createElement("textarea");
        decoder.innerHTML = object.title || object.filename || "";
        this.$root.find(this.selectors.title)
            .attr("href", object.path_viewer)
            .text(decoder.value);
        if (this.transition === "random") {
            // Media still leaving would jump under a different transition
            this.discard(this.$root.find(".slideshow-media.--out"));
            this.setEffect(this.pickEffect());
        }
        // Show right away (like the listing viewer), never wait for the load
        $media.appendTo(this.$root.find(this.selectors.stage));
        var $old = $media.siblings();
        // Outgoing media leaves towards the direction of the incoming one
        $old.removeClass("--in").addClass("--out").attr("data-direction", direction);
        $old.filter("video").each(function () {
            this.pause();
        });
        void $media.get(0).offsetWidth;
        $media.addClass("--in");
        setTimeout(function () {
            _this.discard($old);
        }, 800);
        this.preload();
        this.holdIfSlow($media, isVideo, token);
        if (isVideo) {
            this.trackTimeline($media.get(0), token);
            if (!this.paused) {
                this.playVideo($media.get(0));
            }
            $media.on("ended", function () {
                if (token === _this.token && !_this.paused) {
                    _this.advance();
                }
            });
            return;
        }
        this.runProgress();
        if (!this.paused) {
            this.schedule(this.interval);
        }
        this.upgrade($media, object, token);
    },
    discard: function ($media) {
        $media.each(function () {
            CHV.fn.media.cancel(this);
        });
        $media.remove();
    },
    holdIfSlow: function ($media, isVideo, token) {
        // Spinner + progress hold only when the media takes noticeably long
        var _this = this;
        var el = $media.get(0);
        if (isVideo ? el.readyState >= 2 : el.complete && el.naturalWidth > 0) {
            return;
        }
        var slow = setTimeout(function () {
            if (token === _this.token) {
                _this.stopTimer();
                _this.$root.addClass("--loading");
            }
        }, 400);
        $media.one(isVideo ? "loadeddata error" : "load error", function () {
            clearTimeout(slow);
            if (token !== _this.token || !_this.$root.hasClass("--loading")) {
                return;
            }
            _this.$root.removeClass("--loading");
            if (!isVideo && !_this.paused) {
                _this.schedule(Math.max(0, _this.remaining));
            }
        });
    },
    upgrade: function ($media, object, token) {
        // Silently swap in the full-res file once fetched, timer keeps running
        var src = object.file && object.file.url;
        if (!src || $media.attr("src") === src) {
            return;
        }
        var _this = this;
        var fetch = function () {
            if (token !== _this.token) {
                return;
            }
            _this.fullImage = CHV.fn.media.load(src, function () {
                if (token === _this.token) {
                    $media.attr("src", src);
                }
            });
        };
        // Don't compete with the md download
        var el = $media.get(0);
        if (el.complete) {
            fetch();
        } else {
            $media.one("load error", fetch);
        }
    },
    savePosition: function () {
        var video = this.$root.find("video.--in").get(0);
        if (!video) {
            return;
        }
        var src = video.getAttribute("src");
        var current = video.currentTime;
        // Forget finished or barely started videos
        if (video.ended || !isFinite(video.duration) || current < 1 || video.duration - current < 1) {
            delete this.positions[src];
            return;
        }
        this.positions[src] = current;
    },
    preload: function () {
        var direction = this.getAutoDirection();
        var $upcoming = direction === "shuffle"
            ? this.getUnseen()
            : this.$item[direction + "All"](PF.obj.listing.selectors.list_item);
        var $loadMore = this.$listing.find("[data-action=load-more]");
        if (direction !== "prev" && $upcoming.length <= 3 && $loadMore.exists() && !PF.obj.listing.calling) {
            $loadMore.trigger("click");
        }
        if (direction === "shuffle") {
            $upcoming = this.$shuffled = this.pickShuffled();
        }
        this.preloader.preload(this.$root.find(".slideshow-media.--in").get(0), [
            this.getObject($upcoming.first()),
            this.getObject(this.$item.nextAll(PF.obj.listing.selectors.list_item).first()),
            this.getObject(this.$item.prevAll(PF.obj.listing.selectors.list_item).first()),
        ]);
    },
    runProgress: function () {
        var $progress = this.$root.find(this.selectors.progress);
        var elapsed = this.interval - this.remaining
            + (this.startedAt ? Date.now() - this.startedAt : 0);
        $progress.removeClass("--run").css("animation-delay", -Math.max(0, elapsed) + "ms");
        void $progress.get(0).offsetWidth;
        $progress.addClass("--run");
    },
    schedule: function (delay) {
        var _this = this;
        this.stopTimer();
        this.startedAt = Date.now();
        this.remaining = delay;
        this.timer = setTimeout(function () {
            _this.startedAt = 0;
            _this.advance();
        }, delay);
    },
    stopTimer: function () {
        clearTimeout(this.timer);
        if (this.startedAt) {
            this.remaining -= Date.now() - this.startedAt;
            this.startedAt = 0;
        }
    },
    getAutoDirection: function () {
        return { backward: "prev", shuffle: "shuffle" }[this.direction] || "next";
    },
    getUnseen: function () {
        return this.getItems().not(this.seen);
    },
    pickShuffled: function () {
        var $unseen = this.getUnseen();
        return $unseen.eq(Math.floor(Math.random() * $unseen.length));
    },
    advance: function () {
        this.go(this.getAutoDirection(), true);
    },
    // direction: prev, next (listing order) or shuffle (automatic playback only)
    go: function (direction, auto) {
        var _this = this;
        if (!this.isShown()) {
            return;
        }
        clearTimeout(this.timer);
        this.startedAt = 0;
        var isShuffle = direction === "shuffle";
        var $target;
        if (isShuffle) {
            $target = this.$shuffled !== null && this.$shuffled.exists()
                ? this.$shuffled
                : this.pickShuffled();
        } else {
            $target = this.$item[direction + "All"](PF.obj.listing.selectors.list_item).first();
        }
        if ($target.exists()) {
            this.waits = 0;
            this.show($target, isShuffle ? "next" : direction);
            return;
        }
        var $loadMore = this.$listing.find("[data-action=load-more]");
        if (direction !== "prev" && (PF.obj.listing.calling || $loadMore.exists()) && this.waits < 40) {
            if (!PF.obj.listing.calling) {
                $loadMore.trigger("click");
            }
            this.waits++;
            this.$root.addClass("--loading");
            this.timer = setTimeout(function () {
                if (auto) {
                    _this.advance();
                } else {
                    _this.go(direction, false);
                }
            }, 250);
            return;
        }
        this.waits = 0;
        this.$root.removeClass("--loading");
        var href = $(
            "[data-pagination=" + (isShuffle ? "next" : direction) + "]",
            PF.obj.listing.selectors.content_listing_pagination + ":visible"
        ).attr("href");
        if (href) {
            window.location.href = href + (href.indexOf("?") === -1 ? "?" : "&") + "slideshow=" + direction;
            return;
        }
        if (isShuffle) {
            // Everything was shown, playing again starts a new round
            this.seen = [this.$item.get(0)];
        }
        if (auto) {
            this.pause();
        }
    },
    pause: function () {
        if (this.paused) {
            return;
        }
        this.paused = true;
        this.stopTimer();
        this.$root.addClass("--paused");
        this.$root.find("video.--in").each(function () {
            this.pause();
        });
    },
    play: function () {
        if (!this.paused) {
            return;
        }
        this.paused = false;
        this.$root.removeClass("--paused");
        var $video = this.$root.find("video.--in");
        if ($video.exists()) {
            this.playVideo($video.get(0));
            return;
        }
        if (!this.$root.hasClass("--loading")) {
            this.schedule(Math.max(0, this.remaining));
        }
    },
    toggle: function () {
        this[this.paused ? "play" : "pause"]();
    },
    close: function () {
        if (!this.isShown() || this.closing) {
            return;
        }
        var _this = this;
        this.closing = true;
        this.savePosition();
        this.token++;
        CHV.fn.media.cancel(this.fullImage);
        this.fullImage = null;
        this.preloader.clear();
        clearTimeout(this.timer);
        clearTimeout(this.idleTimer);
        cancelAnimationFrame(this.frame);
        this.startedAt = 0;
        $(document).off(".slideshow");
        this.$root.off();
        if (this.hammer !== null) {
            this.hammer.destroy();
            this.hammer = null;
        }
        // Hold the current media, still, while the fullscreen exit goes on
        this.setEffect("none");
        this.$root.removeClass("--loading --settings").addClass("--closing");
        this.discard(this.$root.find(".slideshow-media.--out"));
        this.$root.find("video").each(function () {
            this.pause();
        });
        var isFullscreen = document.fullscreenElement === this.$root.get(0);
        if (!isFullscreen && !this.wasFullscreen) {
            this.leave();
            return;
        }
        this.wasFullscreen = false;
        if (isFullscreen) {
            var exit = document.exitFullscreen();
            if (exit && exit.catch) {
                exit.catch(function () {});
            }
        }
        this.waitWindowed(function () {
            _this.leave();
        });
    },
    // There is no event for the end of the OS fullscreen transition: wait for the
    // viewport to get its previous size back. On macOS, Chrome restores it early and
    // keeps animating for ~700ms so it needs a minimum time on top. Safari restores it
    // once the animation is done, any extra wait there is noticeable.
    waitWindowed: function (callback) {
        var windowed = this.windowed;
        var start = Date.now();
        var isSafari = /Apple/.test(navigator.vendor);
        var minimum = !isSafari && /Mac/.test(navigator.platform) ? 750 : 0;
        var steady = isSafari ? 25 : 100;
        var size = "";
        var steadyAt = start;
        var check = function () {
            var now = Date.now();
            var current = [window.innerWidth, window.innerHeight, !!document.fullscreenElement].join();
            if (current !== size) {
                size = current;
                steadyAt = now;
            }
            var isRestored = !document.fullscreenElement
                && windowed !== null
                && window.innerWidth === windowed.width
                && window.innerHeight === windowed.height;
            // The size may never match (window changed meanwhile), settle for a steady one
            var isSteady = now - steadyAt >= (isRestored ? steady : 1000);
            if ((isSteady && now - start >= minimum) || now - start >= 3000) {
                callback();
                return;
            }
            setTimeout(check, 25);
        };
        check();
    },
    leave: function () {
        var _this = this;
        var viewer = CHV.fn.listingViewer;
        var $item = this.$item;
        var hasItem = $item !== null && $item.exists();
        var remove = function () {
            _this.discard(_this.$root.find(".slideshow-media"));
            _this.$root.remove();
            _this.$root = null;
            _this.closing = false;
            $("html").removeClass("--slideshow-shown");
            CHV.fn.syncThemeColor();
            // Play the listing GIFs now in view (skipped while shown)
            $(window).trigger("scroll");
        };
        if (hasItem && viewer.canTransition()) {
            viewer.zoomOut(
                $item,
                this.$root.find(".slideshow-media.--in").get(0),
                this.getObject($item),
                remove
            );
            return;
        }
        remove();
        if (hasItem) {
            viewer.scrollToItem($item);
        }
    },
};

CHV.obj.image_viewer = {
    selector: "#image-viewer",
    container: "#image-viewer",
    navigation: ".image-viewer-navigation",
    loading: "#image-viewer-loading",
    loader: "#image-viewer-loader",
};
CHV.obj.image_viewer.$container = $(CHV.obj.image_viewer.container);
CHV.obj.image_viewer.$navigation = $(CHV.obj.image_viewer.navigation);
CHV.obj.image_viewer.$loading = $(CHV.obj.image_viewer.loading);
CHV.obj.image_viewerReady = CHV.obj.image_viewerReady || {};
if (!CHV.obj.image_viewerReady.promise) {
    CHV.obj.image_viewerReady.promise = new Promise(function (resolve) {
        CHV.obj.image_viewerReady.resolve = resolve;
    });
}

CHV.fn.system = {
    checkUpdates: function (callback) {
        $.ajax({
            url: PF.obj.config.base_url + "api/tools/update-check",
            type: "POST",
            cache: false,
        }).always(function (data, status, XHR) {
            if (typeof callback == "function") {
                callback(XHR);
            }
        });
    },
};
if((navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 0) || navigator.platform === 'iPad') {
    $("html").removeClass("device-nonmobile");
}
CHV.fn.bindSelectableItems = function () {
    var el = "content-listing-wrapper";
    var sel = "#" + el;
    if (!$(sel).exists()) {
        $("#content-listing-tabs")
            .wrap("<div id='" + el + "' />");
    } else if ($(sel).hasClass("ui-selectable")) {
        $(sel).selectable("destroy");
    }
    if (!$("[data-content=list-selection]").exists()) {
        return;
    }
    $("html.device-nonmobile " + sel).selectable({
        delay: 150,
        filter: PF.obj.listing.selectors.list_item,
        cancel: ".content-empty, .header, #tab-share, #tab-info, .viewer-title, .header-link, .top-bar, .content-listing-pagination *, #fullscreen-modal, #top-user, #background-cover, .list-item-desc, .list-item-image-tools, [data-action=load-image], #tab-embeds",
        classes: {
            "ui-selected": "selected",
        },
        selected: function (event, ui) {
            var $this = $(ui.selected);
            CHV.fn.list_editor.selectItem($this);
        },
        unselecting: function (event, ui) {
            var $this = $(ui.unselecting);
            CHV.fn.list_editor.unselectItem($this);
        },
    });
};

CHV.fn.isCachedImage = function (src) {
    var image = new Image();
    image.src = src;
    return image.complete || image.width + image.height > 0;
};

CHV.fn.viewerLoadImage = async function () {
    if (typeof CHV.obj.image_viewer.image === "undefined") {
        await CHV.obj.image_viewerReady.promise;
    }
    if (typeof CHV.obj.image_viewer.image === "undefined") {
            return;
    }
    if (CHV.obj.image_viewer.$loading.exists()) {
        CHV.obj.image_viewer.$loading.removeClass("soft-hidden").css({
            zIndex: 2,
        });
        PF.fn.loading.inline(CHV.obj.image_viewer.$loading, {
            color: "white",
            size: "small",
            center: true,
            valign: true,
        });
        CHV.obj.image_viewer.$loading.hide().fadeIn("slow");
    }
    $(CHV.obj.image_viewer.loader).remove();
    if (CHV.obj.image_viewer.image.is_360) {
        PF.fn.loading.destroy(CHV.obj.image_viewer.$loading);
        pannellum.viewer('image-viewer-360', {
            autoLoad: true,
            type: "equirectangular",
            panorama: CHV.obj.image_viewer.image.url,
            preview: CHV.obj.image_viewer.$container.find(".media").eq(0).attr("src"),
            pitch: 2.3,
            yaw: -135.4,
            hfov: 120
        });
        $("#image-viewer-360").removeClass("soft-hidden");
        CHV.obj.image_viewer.$container.find(".media").eq(0).remove();
        return;
    }
    var $viewerClone = CHV.obj.image_viewer.$container.clone();
    $viewerClone.find(CHV.fn.viewerResizer.selector).remove();
    CHV.obj.image_viewer.image.html = $viewerClone.html();
    CHV.obj.image_viewer.$container
        .css("height", CHV.obj.image_viewer.$container.height())
        .prepend(
            $(CHV.obj.image_viewer.image.html).css({
                top: 0,
                zIndex: 0,
                opacity: 0,
                position: "absolute"
            })
        );
    CHV.obj.image_viewer.$container.find(".media").eq(0).css("zIndex", 1);
    var mediaTarget = CHV.obj.image_viewer.$container.find(".media").eq(1);
    var width = mediaTarget.css("width");
    var height = mediaTarget.css("height");
    if(mediaTarget.attr('data-media') === 'video') {
        mediaTarget.replaceWith(
            '<video class="media animate" autoplay controls loop playsinline width="'+width+'" height="'+height+'" src="'+CHV.obj.image_viewer.image.url+'" poster="'+CHV.obj.image_viewer.image.display.url+'" style="opacity: 0;"></video>'
        );
        mediaTarget.src = CHV.obj.image_viewer.image.url;
    } else {
        mediaTarget.attr("src", CHV.obj.image_viewer.image.url);
    }
    mediaTarget
        .imagesLoaded(function () {
            CHV.obj.image_viewer.$container.find(".media").eq(1).css({ position: "", display: "", opacity: 1});
            CHV.obj.image_viewer.$container.find(".media").eq(0).remove();
            $(CHV.obj.image_viewer.container).css('height', '');
            PF.fn.loading.destroy(CHV.obj.image_viewer.$loading);
            // CHV.obj.image_viewer.$container.find("video.media").get(0).play();
        });
};

CHV.fn.viewerResizer = {
    selector: "#image-viewer-resizer",
    storageKey: "viewerMediaMax",
    min: 80,
    step: 20,
    getViewer: function () {
        return document.querySelector(CHV.obj.image_viewer.container);
    },
    getMax: function () {
        return Math.max(this.min, window.innerHeight - 110);
    },
    getHeight: function () {
        var media = this.getViewer().querySelector(".media");
        return media ? media.getBoundingClientRect().height : 0;
    },
    set: function (height) {
        height = Math.round(Math.min(Math.max(height, this.min), this.getMax()));
        this.getViewer().style.setProperty("--sticky-media-max", height + "px");
        return height;
    },
    save: function (height) {
        try {
            localStorage.setItem(this.storageKey, height / window.innerHeight);
        } catch (e) {}
    },
    reset: function () {
        this.getViewer().style.removeProperty("--sticky-media-max");
        try {
            localStorage.removeItem(this.storageKey);
        } catch (e) {}
    },
    restore: function () {
        var ratio = 0;
        try {
            ratio = parseFloat(localStorage.getItem(this.storageKey));
        } catch (e) {}
        if (ratio > 0) {
            this.set(ratio * window.innerHeight);
        }
    },
    init: function () {
        var self = this;
        var handle = document.querySelector(this.selector);
        if (!handle) {
            return;
        }
        this.restore();
        var dragging = false;
        var startY = 0;
        var startHeight = 0;
        var height = 0;
        handle.addEventListener("pointerdown", function (e) {
            if (e.button !== 0) {
                return;
            }
            e.preventDefault();
            dragging = true;
            startY = e.clientY;
            startHeight = height = self.getHeight();
            handle.setPointerCapture(e.pointerId);
            document.documentElement.classList.add("--viewer-resizing");
        });
        handle.addEventListener("pointermove", function (e) {
            if (!dragging) {
                return;
            }
            height = self.set(startHeight + e.clientY - startY);
        });
        var end = function () {
            if (!dragging) {
                return;
            }
            dragging = false;
            document.documentElement.classList.remove("--viewer-resizing");
            self.save(height);
        };
        handle.addEventListener("pointerup", end);
        handle.addEventListener("pointercancel", end);
        handle.addEventListener("dblclick", function () {
            self.reset();
        });
        handle.addEventListener("keydown", function (e) {
            var delta = { ArrowUp: -self.step, ArrowDown: self.step }[e.key];
            if (!delta) {
                return;
            }
            e.preventDefault();
            self.save(self.set(self.getHeight() + delta));
        });
    },
};
$(function () {
    CHV.fn.viewerResizer.init();
});

CHV.obj.embed_share_tpl = {};
CHV.obj.embed_upload_tpl = {};

CHV.obj.topBar = {
    transparencyScrollToggle: function () {
        var Y = $(window).scrollTop();
        $("#top-bar")[(Y > 0 ? "remove" : "add") + "Class"]("transparent");
    },
};

CHV.obj.uploaderReset = {
    isUploading: false,
    canAdd: true,
    queueStatus: "ready",
    uploadThreads: 0,
    uploadParsedIds: [],
    uploadProcessedIds: [],
    files: {},
    results: {
        success: {},
        error: {},
    },
    toggleWorking: 0,
    filesAddId: 0,
    clipboardImages: [],
};

CHV.fn.uploader = {
    files: {},
    selectors: {
        root: "#anywhere-upload",
        show: ".upload-box--show",
        queue: "#anywhere-upload-queue",
        queue_complete: ".queue-complete",
        queue_item: ".queue-item",
        close_cancel: "[data-button=close-cancel]",
        file: "#anywhere-upload-input",
        camera: "#anywhere-upload-input-camera",
        upload_item_template: "#anywhere-upload-item-template",
        item_progress_bar: "[data-content=progress-bar]",
        failed_result: "[data-content=failed-upload-result]",
        fullscreen_mask: "#fullscreen-uploader-mask",
        dropzone: "#uploader-dropzone",
        paste: "#anywhere-upload-paste",
        input: "[data-action=anywhere-upload-input]",
    },
    toggle: function (options, args) {
        this.queueSize();

        var $switch = $("[data-action=top-bar-upload]", ".top-bar");
        var show = !$(CHV.fn.uploader.selectors.root).data("shown");
        var options = $.extend({
            callback: null,
            reset: true,
        },
            options
        );

        if (typeof options.show !== typeof undefined && options.show) {
            show = true;
        }

        PF.fn.growl.close(true);
        PF.fn.close_pops();

        if (
            this.toggleWorking == 1 ||
            $(CHV.fn.uploader.selectors.root).is(":animated") ||
            CHV.fn.uploader.isUploading ||
            ($switch.data("login-needed") && !PF.fn.is_user_logged())
        )
            return;

        this.toggleWorking = 1;

        var animation = {
            time: 500,
            easing: null,
        };
        var callbacks = function () {
            if (!show && options.reset) {
                CHV.fn.uploader.reset();
            }
            PF.fn.topMenu.hide();
            if (typeof options.callback == "function") {
                options.callback(args);
            }
            CHV.fn.uploader.boxSizer();
            CHV.fn.uploader.toggleWorking = 0;
        };

        $(CHV.fn.uploader.selectors.root)[(show ? "add" : "remove") + "Class"](
            this.selectors.show.substring(1)
        );

        if (show) {
            $("html")
                .data({
                    "followed-scroll": $("html").hasClass("followed-scroll"),
                    "top-bar-box-shadow-prevent": true,
                })
                .removeClass("followed-scroll")
                .addClass("overflow-hidden top-bar-box-shadow-none");
            $("#top-bar")
                .data({
                    stock_classes: $("#top-bar").attr("class"),
                })
                .addClass("scroll-up");
            $(".current[data-nav]", ".top-bar").each(function () {
                if ($(this).is("[data-action=top-bar-menu-full]")) return;
                $(this).removeClass("current").attr("data-current", 1);
            });
            if (PF.fn.isDevice("mobile")) {
                var $upload_heading = $(
                    ".upload-box-heading",
                    $(CHV.fn.uploader.selectors.root)
                );
                $upload_heading.css({
                    position: "relative",
                    top: 0.5 * ($(window).height() - $upload_heading.height()) + "px",
                });
            }
            CHV.fn.uploader.focus(function () {
                setTimeout(function () {
                    callbacks();
                }, animation.time);
            });
        } else {
            $("#top-bar")[0].className = $("#top-bar").data('stock_classes');
            $("[data-nav][data-current=1]", ".top-bar").each(function () {
                $(this).addClass("current");
            });
            setTimeout(function () {
                $(CHV.fn.uploader.selectors.fullscreen_mask).css({
                    opacity: 0,
                });
            }, 0.1 * animation.time);
            setTimeout(function () {
                $(CHV.fn.uploader.selectors.fullscreen_mask).remove();
            }, animation.time);

            var _uploadBoxHeight = $(CHV.fn.uploader.selectors.root).outerHeight();
            var _uploadBoxPush =
                _uploadBoxHeight -
                parseInt($(CHV.fn.uploader.selectors.root).data("initial-height")) +
                "px";
            $(CHV.fn.uploader.selectors.root).css({
                transform: "translate(0,-" + _uploadBoxPush + ")",
            });

            setTimeout(function () {
                $(CHV.fn.uploader.selectors.root).css({
                    top: "",
                });
                callbacks();
                $("html,body").removeClass("overflow-hidden").data({
                    "top-bar-box-shadow-prevent": false,
                });
                $("#top-bar *").trigger("blur");
            }, animation.time);
        }

        $(CHV.fn.uploader.selectors.root).data("shown", show);

        $switch.toggleClass("current").removeClass("opened");
    },

    reset: function () {
        $.extend(this, $.extend(true, {}, CHV.obj.uploaderReset));
        $("[data-text=queue-progress]", this.selectors.root).text("0");
        $("li", this.selectors.queue).remove();
        $(this.selectors.root).height("").css({
            "overflow-y": "",
            "overflow-x": "",
        });

        $(this.selectors.queue)
            .addClass("queueEmpty")
            .removeClass(this.selectors.queue_complete.substring(1));

        $(this.selectors.input, this.selectors.root).each(function () {
            $(this).prop("value", null);
        });
        $("[data-group=upload-result] textarea", this.selectors.root).prop(
            "value",
            ""
        );
        $.each(
            [
                "upload-queue-ready",
                "uploading",
                "upload-result",
                "upload-queue-ready",
                "upload-queue",
            ],
            function (i, v) {
                $("[data-group=" + v + "]").hide();
            }
        );
        $("[data-group=upload]", this.selectors.root).show();
        // Force HTML album selection (used for upload to current album)
        $("[name=upload-album-id]", this.selectors.root).prop("value", function () {
            var $selected = $("option[selected]", this);
            if ($selected.exists()) {
                return $selected.attr("value");
            }
        });

        $(this.selectors.root)
            .removeClass("queueCompleted queueReady queueUploading queueHasResults")
            .addClass("queueEmpty")
            .attr("data-queue-size", 0);

        // Always ask for category
        $("[name=upload-category-id]", this.selectors.root).prop("value", "");
        $("[name=upload-nsfw]", this.selectors.root).prop(
            "checked",
            this.defaultChecked
        );

        this.boxSizer(true);
    },

    focus: function (callback) {
        if ($(this.selectors.fullscreen_mask).exists()) return;
        if (!$("body").is("#upload")) {
            $("body").append(
                $("<div/>", {
                    id: this.selectors.fullscreen_mask.replace("#", ""),
                    class: "fullscreen black",
                }).css({
                    top: PF.fn.isDevice("phone") ?
                        0 : $(CHV.fn.uploader.selectors.root).data("top"),
                })
            );
        }
        setTimeout(function () {
            if (!$("body").is("#upload")) {
                $(CHV.fn.uploader.selectors.fullscreen_mask).css({
                    opacity: 1,
                });
            }
            setTimeout(
                function () {
                    if (typeof callback == "function") {
                        callback();
                    }
                },
                PF.fn.isDevice(["phone", "phablet"]) ? 0 : 250
            );
        }, 1);
    },

    boxSizer: function (forced) {
        var shown = $(this.selectors.root).is(this.selectors.show);
        var doit = shown || forced;
        if (shown) {
            $("html").addClass("overflow-hidden");
        }
        if (!doit) return;
        $(this.selectors.root).height("");
        if (!$("body").is("#upload") &&
            $(this.selectors.root).outerHeight() > $(window).height()
        ) {
            $(this.selectors.root).height(
                $(window).height() - $("#top-bar").height()
            ).css({
                "overflow-y": "scroll",
                "overflow-x": "auto",
            });
            $("html").addClass("overflow-hidden");
        } else {
            $(this.selectors.root).css("overflow-y", "");
        }
    },

    pasteURL: function () {
        var textarea = $("[name=urls]", PF.obj.modal.selectors.root);
        var value = textarea.val();
        if (value) {
            CHV.fn.uploader.toggle({ show: true });
            CHV.fn.uploader.add({}, value);
        }
    },

    pasteImageHandler: function (e) {
        // Leave the inputs alone
        if ($(e.target).is(":input")) {
            return;
        }
        // Get the items from the clipboard
        if (typeof e.clipboardData !== typeof undefined && e.clipboardData.items) {
            var items = e.clipboardData.items;
        } else {
            setTimeout(function () {
                // Hack to get the items after paste
                e.clipboardData = {};
                e.clipboardData.items = [];
                $.each($("img", CHV.fn.uploader.$pasteCatcher), function (i, v) {
                    e.clipboardData.items.push(PF.fn.dataURItoBlob($(this).attr("src")));
                });
                $(CHV.fn.uploader.selectors.paste).html("");
                return CHV.fn.uploader.pasteImageHandler(e);
            }, 1);
        }
        if (items) {
            const files = new Array();
            const urls = new Array();
            const regex = new RegExp("^(image|video)/", "i");
            let uploaderIsVisible = $(CHV.fn.uploader.selectors.root).data("shown");
            for (var i = 0; i < items.length; i++) {
                if (regex.test(items[i].type)) {
                    let file = items[i].getAsFile();
                    files.push(file);
                } else if (items[i].kind == 'string') {
                    if (!CHV.obj.config.upload.url) {
                        continue;
                    }
                    items[i].getAsString(function (s) {
                        CHV.fn.uploader.add({}, s);
                    })
                    urls.push(i);
                }
            }
            if (files.length == 0 && urls.length == 0) {
                return;
            }

            var pushEvent = {
                originalEvent: {
                    dataTransfer: {
                        files: [...files]
                    },
                    preventDefault: function () { },
                    stopPropagation: function () { },
                }
            }
            if (!uploaderIsVisible) {
                CHV.fn.uploader.toggle({
                    callback: function () {
                        CHV.fn.uploader.add(pushEvent);
                    },
                });
            } else {
                CHV.fn.uploader.add(pushEvent);
            }
        }
    },

    add: function (e, urls) {

        if (!this.canAdd) {
            var e = e.originalEvent;
            e.preventDefault();
            e.stopPropagation();
            return false;
        }

        var $file_input = $(this.selectors.file);
        $file_input.replaceWith(($file_input = $file_input.clone(true)));
        var item_queue_template = $(this.selectors.upload_item_template).html();
        let files = [];
        let directories = [];

        function addDirectoryItem(item, files, directories, isLast) {
            if (item.isDirectory) {
                var directoryReader = item.createReader();
                directoryReader.readEntries(function (entries) {
                    var size = entries.length;
                    var i = 0;
                    entries.forEach(function (entry) {
                        i++;
                        if (entry.name === '.DS_Store') {
                            return;
                        }
                        addDirectoryItem(entry, files, directories, size === i);
                    });
                });
                directories.push(item.name)
            } else {
                item.file(function (file) {
                    files.push(file);
                    if (isLast) {
                        CHV.fn.uploader.add({
                            originalEvent: {
                                preventDefault: function () { },
                                stopPropagation: function () { },
                                dataTransfer: {
                                    parsedItems: true,
                                    files: [...files]
                                }
                            }
                        })
                    }
                });
            }
        }

        if (typeof urls == typeof undefined) {
            var e = e.originalEvent;
            e.preventDefault();
            e.stopPropagation();
            var data = e.dataTransfer || e.target;

            if ("items" in data) {
                var items = data.items;
                for (var i = 0; i < items.length; i++) {
                    var item = items[i].webkitGetAsEntry();
                    if (item) {
                        addDirectoryItem(item, files, directories, false);
                    }
                }
            }
            if ("files" in data) {
                files = Array.isArray(data.files)
                    ? data.files.slice()
                    : $.makeArray(data.files);
                files = files.filter(function (o) {
                    return (directories.indexOf(o.name) < 0);
                });
            }

            // Keep a map for the clipboard images
            // if (e.clipboard) {
            //     md5 = PF.fn.md5(e.dataURL);
            //     if ($.inArray(md5, this.clipboardImages) != -1) {
            //         return null;
            //     }
            //     this.clipboardImages.push(md5);
            // }

            // Filter non-images
            var failed_files = [];
            for (var i = 0; i < files.length; i++) {
                var file = files[i];
                file.checksum = null;
                file.fromClipboard = e.clipboard == true;
                file.uid = i;
                if (directories.includes(file.name)) {
                    continue;
                }
                ((currentFile) => {
                    hashFile(currentFile).then(hash => {
                        currentFile.checksum = hash;
                    }).catch(error => {
                        console.error("Error hashing file:", error);
                    });
                })(file);
                var image_type_str;
                if (typeof file.type == "undefined" || file.type == "") {
                    // Some browsers (Android) don't set the correct file.type
                    image_type_str = file.name
                        .substr(file.name.lastIndexOf(".") + 1)
                        .toLowerCase();
                } else {
                    image_type_str = file.type
                        .replace("image/", "")
                        .replace("video/", "");
                }
                // Size filter
                if (file.size > CHV.obj.config.image.max_filesize.getBytes()) {
                    failed_files.push({
                        uid: i,
                        name: file.name.truncate_middle() + " - " + PF.fn._s("File too big."),
                        error: 'MEDIA_ERR_FILE_SIZE',
                    });
                    continue;
                }
                // Android can output something like image:10 as the full file name so ignore this filter
                if (
                    CHV.obj.config.upload.image_types.indexOf(image_type_str) == -1 &&
                    /android/i.test(navigator.userAgent) == false
                ) {
                    failed_files.push({
                        uid: i,
                        name: file.name.truncate_middle() +
                            " - " +
                            PF.fn._s("Invalid or unsupported file format."),
                        error: 'MEDIA_ERR_FILETYPE',
                    });
                    continue;
                }
            }
            for (var i = 0; i < failed_files.length; i++) {
                var failed_file = failed_files[i];
                files = files.filter(function(file) {
                    return file.uid !== failed_file.uid;
                });
            }
            if (failed_files.length > 0 && files.length == 0) {
                var failed_message = "";
                for (var i = 0; i < failed_files.length; i++) {
                    failed_message +=
                        "<li>" + PF.fn.htmlEncode(failed_files[i].name) + "</li>";
                }
                PF.fn.modal.simple({
                    title: PF.fn._s("Some files couldn't be added"),
                    message: "<ul>" + "<li>" + failed_message + "</ul>",
                });
                return;
            }
            if (files.length == 0) {
                return;
            }
        } else {
            // Remote files
            // Strip HTML + BBCode
            urls = urls.replace(/(<([^>]+)>)/g, "").replace(/(\[([^\]]+)\])/g, "");
            files = urls.match_urls();
            if (!files) return;
            files = files.array_unique();
            files = $.map(files, function (file, i) {
                return {
                    uid: i,
                    name: file,
                    url: file,
                };
            });
        }

        // Empty current files object?
        if ($.isEmptyObject(this.files)) {
            for (var i = 0; i < files.length; i++) {
                this.files[files[i].uid] = files[i];
                this.filesAddId++;
            }
        } else {
            /**
             * Check duplicates by file name (local and remote)
             * This is basic but is the quickest way to do it
             * Note: it doesn't work on iOS for local files http://stackoverflow.com/questions/18412774/get-real-file-name-in-ios-6-x-filereader
             */
            var current_files = [];
            for (var key in this.files) {
                if (
                    typeof this.files[key] == "undefined" ||
                    typeof this.files[key] == "function"
                )
                    continue;
                current_files.push(encodeURI(this.files[key].name));
            }
            files = $.map(files, function (file, i) {
                if ($.inArray(encodeURI(file.name), current_files) != -1) {
                    return null;
                }
                file.uid = CHV.fn.uploader.filesAddId;
                CHV.fn.uploader.filesAddId++;
                return file;
            });
            for (var i = 0; i < files.length; i++) {
                this.files[files[i].uid] = files[i];
            }
        }

        $(this.selectors.queue, this.selectors.root).append(
            item_queue_template.repeat(files.length)
        );

        $(
            this.selectors.queue +
            " " +
            this.selectors.queue_item +
            ":not([data-id])",
            this.selectors.root
        ).hide(); // hide the stock items

        var failed_before = failed_files,
            failed_files = [],
            j = 0,
            default_options = {
                canvas: true,
                maxWidth: 610,
            };

        function getQueueItem(uid) {
            return $(
                CHV.fn.uploader.selectors.queue_item +
                "[data-id=" + uid +"]",
                CHV.fn.uploader.selectors.queue
            );
        }

        function displayQueueIfNotVisible() {
            if (!$(
                "[data-group=upload-queue]",
                CHV.fn.uploader.selectors.root
            ).is(":visible")) {
                $(
                    "[data-group=upload-queue]",
                    CHV.fn.uploader.selectors.root
                ).css("display", "block");
            }
        }

        function getTitle(file) {
            var title = null;
            if (typeof file.name !== typeof undefined) {
                var basename = PF.fn.baseName(file.name);
                title = $.trim(
                    basename
                        .substring(0, 100)
                        .capitalizeFirstLetter()
                );
            }
            return title;
        }

        async function loadVideo(url, callback) {
            const video = document.createElement("video");
            let settled = false;
            let loadStarted = false;
            const finish = (...args) => {
                if (settled) {
                    return;
                }
                settled = true;
                clearTimeout(timeout);
                video.remove();
                callback(...args);
            };
            // No frame when the browser won't decode one (e.g. iOS blocks media loading when
            // autoplay isn't allowed: Low Power Mode, Auto-Play Video Previews off).
            // The queue item renders its own no-preview state (HTML/CSS).
            const finishWithPlaceholder = () => {
                finish({ videoWidth: video.videoWidth, videoHeight: video.videoHeight }, null);
            };
            const capture = () => {
                if (settled) {
                    return;
                }
                if (video.readyState < 2) { // HAVE_CURRENT_DATA
                    finishWithPlaceholder();
                    return;
                }
                const canvas = document.createElement("canvas");
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext("2d").drawImage(video, 0, 0, canvas.width, canvas.height);
                finish(video, canvas);
            };
            const captureWhenFrameReady = () => {
                if ("requestVideoFrameCallback" in video) {
                    video.requestVideoFrameCallback(() => capture());
                    setTimeout(() => {
                        if (video.readyState >= 2) {
                            capture();
                        }
                    }, 1000); // rVFC may never fire on a paused element
                } else {
                    capture();
                }
            };
            // Safari may fire `seeking` without ever firing `seeked`: never wait forever
            const timeout = setTimeout(capture, 10000);
            video.onerror = () => {
                const videoError = {
                    1: "MEDIA_ERR_ABORTED",
                    2: "MEDIA_ERR_NETWORK",
                    3: "MEDIA_ERR_DECODE",
                    4: "MEDIA_ERR_SRC_NOT_SUPPORTED",
                };
                const error = videoError[video.error.code];
                console.error("Error loading video", error);
                finish({ type: "error", error: error });
            };
            video.addEventListener("loadstart", () => {
                loadStarted = true;
            }, { once: true });
            video.addEventListener("loadedmetadata", function () {
                if (!isFinite(video.duration)) {
                    // Unknown duration (e.g. MediaRecorder WebM): use the first frame
                    if (video.readyState >= 2) {
                        capture();
                    } else {
                        video.addEventListener("loadeddata", capture, { once: true });
                    }
                    return;
                }
                // Keep playing (muted, removed on finish): pausing may stop iOS from fetching the frame
                video.addEventListener("seeked", captureWhenFrameReady, { once: true });
                video.currentTime = video.duration / 4;
                setTimeout(() => {
                    if (video.readyState >= 2) {
                        capture();
                    }
                }, 3000); // fallback when `seeked` never arrives
            });
            const onPlayBlocked = () => {
                // iOS refuses to even start loading (no `loadstart`, networkState stays EMPTY)
                setTimeout(() => {
                    if (!loadStarted && video.networkState === 0) { // NETWORK_EMPTY
                        finishWithPlaceholder();
                    }
                }, 1000);
            };
            video.muted = true;
            video.playsInline = true;
            video.autoplay = true;
            video.setAttribute("muted", "");
            video.setAttribute("playsinline", "");
            video.preload = "auto";
            // iOS won't load or play a detached/invisible video: keep it in the viewport, unnoticeable
            video.style.cssText = "position:fixed;right:0;bottom:0;width:1px;height:1px;opacity:0.01;pointer-events:none;z-index:-1;";
            document.body.appendChild(video);
            video.src = url;
            video.load();
            // iOS only fetches data once playback starts
            try {
                const playPromise = video.play();
                if (playPromise && typeof playPromise.catch === "function") {
                    playPromise.catch(onPlayBlocked);
                }
            } catch (e) {
                onPlayBlocked();
            }
        }

        function setQueueReady($queue_item, img) {
            $queue_item.show();
            $(CHV.fn.uploader.selectors.root)
                .addClass("queueReady")
                .removeClass("queueEmpty");
            $("[data-group=upload-queue-ready]", CHV.fn.uploader.selectors.root).show();
            $("[data-group=upload]", CHV.fn.uploader.selectors.root).hide();
            $queue_item.find(".load-url").remove();
            if (!img) {
                $queue_item.addClass("no-preview");
                displayQueueIfNotVisible();
                CHV.fn.uploader.boxSizer();
                return;
            }
            $queue_item
                .find(".preview")
                .removeClass("soft-hidden")
                .show()
                .append(img);
            $img = $queue_item.find(".preview").find("img,canvas");
            $img.attr("class", "canvas");
            queue_item_h = $queue_item.height();
            queue_item_w = $queue_item.width();
            var img_w = parseInt($img.attr("width")) || $img.width();
            var img_h = parseInt($img.attr("height")) || $img.height();
            var img_r = img_w / img_h;
            $img.hide();
            if (img_w > img_h || img_w == img_h) {
                // Landscape
                var queue_img_h = img_h < queue_item_h ? img_h : queue_item_h;
                if (img_w > img_h) {
                    $img.height(queue_img_h).width(queue_img_h * img_r);
                }
            }
            if (img_w < img_h || img_w == img_h) {
                // Portrait
                var queue_img_w = img_w < queue_item_w ? img_w : queue_item_w;
                if (img_w < img_h) {
                    $img.width(queue_img_w).height(queue_img_w / img_r);
                }
            }
            if (img_w == img_h) {
                $img.height(queue_img_h).width(queue_img_w);
            }
            $img
                .css({
                    marginTop: -$img.height() / 2,
                    marginLeft: -$img.width() / 2,
                })
                .show();
            displayQueueIfNotVisible();
            CHV.fn.uploader.boxSizer();
        }

        function someFilesFailed(j, files, failed_files) {
            if (j !== files.length) {
                return;
            }
            if (typeof failed_before !== "undefined") {
                failed_files = failed_files.concat(failed_before);
            }
            PF.fn.loading.destroy("fullscreen");
            if (failed_files.length > 0) {
                var failed_message = "";
                for (var i = 0; i < failed_files.length; i++) {
                    failed_message +=
                        "<li>" +
                        PF.fn.htmlEncode(failed_files[i].name) +
                        " - " +
                        PF.fn.htmlEncode(failed_files[i].error) +
                        "</li>";
                    delete CHV.fn.uploader.files[failed_files[i].uid];
                    $(
                        "li[data-id=" + failed_files[i].uid + "]",
                        CHV.fn.uploader.selectors.queue
                    )
                        .find("[data-action=cancel]")
                        .click();
                }
                PF.fn.modal.simple({
                    title: PF.fn._s("Some files couldn't be loaded"),
                    message: "<ul>" + failed_message + "</ul>",
                });
            } else {
                CHV.fn.uploader.focus();
            }
            CHV.fn.uploader.boxSizer();
        }

        function CHVLoadImage(i) {
            if (typeof i == typeof undefined) {
                var i = 0;
            }
            if (!(i in files)) {
                if (i === Math.max(0, files.length - 1)) {
                    PF.fn.loading.destroy("fullscreen");
                }
                return;
            }
            var file = files[i];
            if (directories.includes(file.name)) {
                return;
            }
            $(
                CHV.fn.uploader.selectors.queue_item + ":not([data-id]) .load-url",
                CHV.fn.uploader.selectors.queue
            )[typeof file.url !== "undefined" ? "show" : "remove"]();
            loadImage.parseMetaData(file.url ? file.url : file, function (data) {
                $(
                    CHV.fn.uploader.selectors.queue_item +
                    ":not([data-id]) .preview:empty",
                    CHV.fn.uploader.selectors.queue
                )
                    .first()
                    .closest("li")
                    .attr("data-id", file.uid);

                if(typeof file.type !== "undefined" && file.type.startsWith('video/')) {
                    var $queue_item = getQueueItem(file.uid);
                    var title = getTitle(file);
                    var videoUrl = URL.createObjectURL(file);
                    loadVideo(
                        videoUrl,
                        function(video, canvas) {
                            ++j;
                            if (video.type === "error") {
                                failed_files.push({
                                    uid: file.uid,
                                    name: file.name.truncate_middle(),
                                    error: video.error
                                });
                            } else {
                                CHV.fn.uploader.files[file.uid].parsedMeta = {
                                    title: title,
                                    width: video.videoWidth,
                                    height: video.videoHeight,
                                    mimetype: file.type,
                                };
                                setQueueReady($queue_item, canvas);
                            }
                            someFilesFailed(j, files, failed_files);
                        }
                    )
                } else {
                    loadImage(
                        file.url ? file.url : file,
                        function (img, imgData) {
                            ++j;
                            var $queue_item = getQueueItem(file.uid);
                            if (img.type === "error") {
                                failed_files.push({
                                    uid: file.uid,
                                    name: file.name.truncate_middle(),
                                    error: 'MEDIA_ERR_SRC_FORMAT'
                                });
                            } else {
                                displayQueueIfNotVisible();
                                var mimetype = "image/jpeg"; // default for URL uploads
                                if(file.hasOwnProperty("type")) {
                                    mimetype = file.type;
                                } else {
                                    file.type = mimetype;
                                }
                                if (typeof data.buffer !== typeof undefined) {
                                    var buffer = new Uint8Array(data.buffer).subarray(0, 4);
                                    var header = "";
                                    for (var i = 0; i < buffer.length; i++) {
                                        header += buffer[i].toString(16);
                                    }
                                    var header_to_mime = {
                                        "89504e47": "image/png",
                                        "47494638": "image/gif",
                                        "ffd8ffe0": "image/jpeg",
                                        "ffd8ffe1": "image/jpeg",
                                        "ffd8ffe2": "image/jpeg",
                                        "ffd8ffe3": "image/jpeg",
                                        "ffd8ffe8": "image/jpeg"
                                    };
                                    if (typeof header_to_mime[header] !== typeof undefined) {
                                        mimetype = header_to_mime[header];
                                    }
                                }
                                var title = getTitle(file);
                                CHV.fn.uploader.files[file.uid].parsedMeta = {
                                    title: title,
                                    width: imgData.originalWidth,
                                    height: imgData.originalHeight,
                                    mimetype: mimetype,
                                };
                                setQueueReady($queue_item, img);
                            }
                            someFilesFailed(j, files, failed_files);
                        },
                        $.extend({}, default_options, {
                            orientation: data.exif ? data.exif.get("Orientation") : 1,
                        })
                    );
                }
                setTimeout(function () {
                    CHVLoadImage(i + 1);
                }, 25);
            });
        }

        PF.fn.loading.fullscreen();
        CHVLoadImage();
        this.queueSize();
    },

    queueSize: function () {
        $(this.selectors.root).attr("data-queue-size", Object.size(this.files));
        $("[data-text=queue-objects]", this.selectors.root).text(
            PF.fn._np("count", "file", "files", Object.size(this.files))
        );
        $("[data-text=queue-size]", this.selectors.root).text(
            Object.size(this.files)
        );
    },

    queueProgress: function (e, id) {
        var queue_size = Object.size(this.files);
        this.files[id].progress = e.loaded / e.total;
        var progress = 0;
        for (var i = 0; i < queue_size; i++) {
            if (
                typeof this.files[i] == typeof undefined ||
                !("progress" in this.files[i])
            )
                continue;
            progress += this.files[i].progress;
        }
        var value = parseInt((100 * progress) / queue_size);
        var current = parseInt($("[data-text=queue-progress]", this.selectors.root).text());
        if(value > current) {
            $("[data-text=queue-progress]", this.selectors.root).text(value);
        }
    },

    upload: async function ($queue_item) {
        var id = $queue_item.data("id");
        var nextId = $queue_item.next().exists() ?
            $queue_item.next().data("id") :
            false;

        // Already working on this?
        if ($.inArray(id, this.uploadParsedIds) !== -1) {
            if ($queue_item.next().exists()) {
                this.upload($queue_item.next());
            }
            return;
        }

        var self = this;

        this.uploadParsedIds.push(id);

        var f = this.files[id];
        if (typeof f == typeof undefined) {
            return;
        }

        var queue_is_url = typeof f.url !== typeof undefined;
        if(!queue_is_url) {
            const waitForChecksum = async (id) => {
                while (CHV.fn.uploader.files[id].checksum === null) {
                    await new Promise(resolve => setTimeout(resolve, 1000));
                }
            };
            await waitForChecksum(id);
        }

        var source = queue_is_url ? f.url : f;
        var hasForm = typeof f.formValues !== typeof undefined;

        if (typeof f == typeof undefined) {
            if ($queue_item.next().exists()) {
                this.upload($queue_item.next());
            }
            return;
        }

        this.uploadThreads += 1;

        if (this.uploadThreads < CHV.obj.config.upload.threads && nextId) {
            this.upload($queue_item.next());
        }

        this.isUploading = true;

        var form = new FormData();
        var formData = {
            source: null,
            type: queue_is_url ? "url" : "file",
            action: "upload",
            privacy: $("[data-privacy]", this.selectors.root).first().data("privacy") || null,
            timestamp: this.timestamp,
            csrf_token: PF.obj.config.csrf_token,
            expiration: $("[name=upload-expiration]", this.selectors.root).val() || null,
            category_id: $("[name=upload-category-id]", this.selectors.root).val() || null,
            nsfw: $("[name=upload-nsfw]", this.selectors.root).prop("checked") ?
                1 : 0,
            album_id: $("[name=upload-album-id]", this.selectors.root).val() || null,
            tags: $("[name=upload-tags]", this.selectors.root).val() || null,
            mimetype: f.type,
        };

        if (queue_is_url) {
            formData.source = source;
        } else {
            form.append("source", source, f.name); // Stupid 3rd argument for file
        }
        if (hasForm) {
            // Merge with each queue item form data
            $.each(f.formValues, function (i, v) {
                if(i === "tags") {
                    let fTags = v ? v.split(",") : [];
                    let uTags = formData.tags ? formData.tags.split(",") : [];
                    v = $.merge(fTags, uTags).join(",");
                }
                formData[i.replace(/image_/g, "")] = v;
            });
        }

        $.each(formData, function (i, v) {
            if (v === null) return true;
            form.append(i, v);
        });
        form.append("checksum", f.checksum);

        this.files[id].xhr = new XMLHttpRequest();

        $queue_item.removeClass("waiting");
        $(".block.edit, .queue-item-button.edit", $queue_item).remove();

        if (!queue_is_url) {
            this.files[id].xhr.upload.onprogress = function (e) {
                if (e.lengthComputable) {
                    CHV.fn.uploader.queueProgress(e, id);
                    percentComplete = parseInt((e.loaded / e.total) * 100);
                    $(CHV.fn.uploader.selectors.item_progress_bar, $queue_item).width(
                        100 - percentComplete + "%"
                    );
                    if (percentComplete == 100) {
                        CHV.fn.uploader.itemLoading($queue_item);
                    }
                }
            };
        } else {
            this.queueSize();
            this.queueProgress({
                loaded: 1,
                total: 1,
            },
                id
            );
            this.itemLoading($queue_item);
        }

        this.files[id].xhr.onreadystatechange = function () {
            if(this.readyState !== 4) {
                return;
            }
            var is_error = false;
            if (
                this.readyState == 4 &&
                typeof CHV.fn.uploader.files[id].xhr !== "undefined" &&
                CHV.fn.uploader.files[id].xhr.status !== 0
            ) {
                self.uploadProcessedIds.push(id);
                self.uploadThreads -= 1;

                $(".loading-indicator", $queue_item).remove();
                $queue_item.removeClass("waiting uploading");

                try {
                    var JSONresponse =
                        this.responseType !== "json" ?
                            JSON.parse(this.response) :
                            this.response;
                    if (typeof JSONresponse !== "undefined" && this.status == 200) {
                        $("[data-group=image-link]", $queue_item).attr(
                            "href",
                            JSONresponse.image.path_viewer
                        );
                    } else {
                        if (JSONresponse.error.context == "PDOException") {
                            JSONresponse.error.message = "Database error";
                        }
                        JSONresponse.error.message =
                            PF.fn.htmlEncode(CHV.fn.uploader.files[id].name.truncate_middle()) +
                            " - " +
                            JSONresponse.error.message;
                    }
                    CHV.fn.uploader.results[this.status == 200 ? "success" : "error"][
                        id
                    ] = JSONresponse;

                    if (this.status !== 200) is_error = true;
                } catch (err) {
                    is_error = true;

                    var err_handle;

                    if (typeof JSONresponse == typeof undefined) {
                        // Server epic error
                        err_handle = {
                            status: 500,
                            statusText: "Internal server error",
                        };
                    } else {
                        err_handle = {
                            status: 400,
                            statusText: JSONresponse.error.message,
                        };
                    }

                    JSONresponse = {
                        status_code: err_handle.status,
                        error: {
                            message: PF.fn.htmlEncode(CHV.fn.uploader.files[id].name.truncate_middle()) +
                                " - Server error (" +
                                err_handle.statusText +
                                ")",
                            code: err_handle.status,
                            context: "XMLHttpRequest",
                        },
                        status_txt: err_handle.statusText,
                    };

                    var error_key = Object.size(CHV.fn.uploader.results.error) + 1;

                    CHV.fn.uploader.results.error[error_key] = JSONresponse;
                }

                $queue_item.addClass(!is_error ? "completed" : "failed");

                if (
                    typeof JSONresponse.error !== "undefined" &&
                    typeof JSONresponse.error.message !== "undefined"
                ) {
                    $queue_item
                        .attr("rel", "tooltip")
                        .data("tiptip", "top")
                        .attr("title", JSONresponse.error.message);
                    PF.fn.bindtipTip($queue_item);
                }

                if (self.uploadThreads < CHV.obj.config.upload.threads && nextId) {
                    CHV.fn.uploader.upload($queue_item.next());
                    $(CHV.fn.uploader.selectors.root).addClass("queueHasResults");
                }

                if (self.uploadProcessedIds.length == Object.size(self.files)) {
                    CHV.fn.uploader.displayResults();
                }

                $(".done", $queue_item).fadeOut();
            }
        };

        this.files[id].xhr.open("POST", PF.obj.config.json_api, true);
        this.files[id].xhr.setRequestHeader("Accept", "application/json");

        const chunkSize = CHV.obj.config.upload.chunkSize;
        if (!queue_is_url && source.size >= chunkSize) {
            CHV.fn.uploader.files[id].chunksXHRs = [];
            let chunkedUpload = {
                type: "chunked",
                source: source.name,
                action: "chunked-upload",
                checksum: source.checksum,
                size: source.size,
                csrf_token: PF.obj.config.csrf_token,
            };
            const xhrInit = new XMLHttpRequest();
            xhrInit.open("POST", PF.obj.config.json_api, true);
            xhrInit.setRequestHeader("Accept", "application/json");
            xhrInit.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
            xhrInit.onreadystatechange = function () {
                if (xhrInit.readyState !== 4) return;
                if (xhrInit.status === 200) {
                    let response;
                    try {
                        response = JSON.parse(xhrInit.responseText);
                    } catch (e) {
                        response = {};
                    }
                    if (!response.success) {
                        if (CHV.fn.uploader.files[id]) {
                            CHV.fn.uploader.files[id].xhr.status = xhrInit.status;
                            CHV.fn.uploader.files[id].xhr.responseText = xhrInit.responseText;
                            CHV.fn.uploader.files[id].xhr.onreadystatechange();
                        }
                        return;
                    }
                    const upload_id = response.success.upload_id;
                    const token = response.success.token;
                    const hash = response.success.hash;
                    const totalChunks = Math.ceil(source.size / chunkSize);
                    const chunkBlobs = [];
                    let offset = 0;
                    while (offset < source.size) {
                        const end = Math.min(offset + chunkSize, source.size);
                        chunkBlobs.push(source.slice(offset, end));
                        offset = end;
                    }
                    let uploadedChunks = 0;
                    let uploadingError = false;
                    let isFinalizing = false;
                    const maxParallel = 2;
                    let chunkResults = new Array(totalChunks);
                    function uploadChunk(blob, index) {
                        return new Promise((resolve, reject) => {
                            const chunkXHR = new XMLHttpRequest();
                            chunkXHR.open("POST", PF.obj.config.json_api, true);
                            chunkXHR.setRequestHeader("X-Action", "upload-chunk");
                            chunkXHR.setRequestHeader("X-Upload-Id", upload_id);
                            chunkXHR.setRequestHeader("X-Token", token);
                            chunkXHR.setRequestHeader("X-Hash", hash);
                            chunkXHR.setRequestHeader("X-Index", index + 1);
                            chunkXHR.setRequestHeader("X-Auth-Token", PF.obj.config.csrf_token);
                            chunkXHR.setRequestHeader("X-Type", "file");
                            chunkXHR.setRequestHeader("Accept", "application/json");
                            chunkXHR.upload.onprogress = function (e) {
                                if (!e.lengthComputable) return;
                                const loaded = (index * chunkSize) + e.loaded;
                                const overallProgress = {
                                    loaded: loaded,
                                    total: source.size
                                };
                                CHV.fn.uploader.queueProgress(overallProgress, id);
                                var $el = $(CHV.fn.uploader.selectors.item_progress_bar, $queue_item);
                                const percentComplete = parseInt((overallProgress.loaded / overallProgress.total) * 100);
                                if (percentComplete > parseInt($el.data("completed") || 0)) {
                                    $el
                                        .data("completed", percentComplete)
                                        .width(100 - percentComplete + "%");
                                }
                            };
                            chunkXHR.onreadystatechange = function () {
                                if (chunkXHR.readyState !== 4) return;
                                if (chunkXHR.status === 200) {
                                    chunkResults[index] = true;
                                    uploadedChunks++;
                                    resolve();
                                } else {
                                    uploadingError = true;
                                    if (CHV.fn.uploader.files[id]) {
                                        CHV.fn.uploader.files[id].xhr.status = 400;
                                        CHV.fn.uploader.files[id].xhr.responseText = JSON.stringify({
                                            status_code: 400,
                                            error: {
                                                message: "Failed to upload chunk " + (index + 1)
                                            }
                                        });
                                        CHV.fn.uploader.files[id].xhr.onreadystatechange();
                                    }
                                    reject();
                                }
                            };
                            chunkXHR.onerror = function () {
                                uploadingError = true;
                                if (CHV.fn.uploader.files[id]) {
                                    CHV.fn.uploader.files[id].xhr.status = 400;
                                    CHV.fn.uploader.files[id].xhr.responseText = JSON.stringify({
                                        status_code: 400,
                                        error: {
                                            message: "Failed to upload chunk " + (index + 1)
                                        }
                                    });
                                    CHV.fn.uploader.files[id].xhr.onreadystatechange();
                                }
                                reject();
                            };
                            chunkXHR.send(blob);
                            CHV.fn.uploader.files[id].chunksXHRs.push(chunkXHR);
                        });
                    }

                    async function runParallelUploads() {
                        let nextChunk = 0;
                        let running = 0;
                        return new Promise((resolve, reject) => {
                            function launchNext() {
                                if (uploadingError || isFinalizing) return;
                                while (running < maxParallel && nextChunk < totalChunks) {
                                    const idx = nextChunk++;
                                    running++;
                                    uploadChunk(chunkBlobs[idx], idx)
                                        .then(() => {
                                            running--;
                                            if (uploadingError || isFinalizing) return;
                                            if (uploadedChunks === totalChunks && !isFinalizing) {
                                                isFinalizing = true;
                                                CHV.fn.uploader.itemLoading($queue_item);
                                                const finalForm = new FormData();
                                                for (let key in formData) {
                                                    if (formData[key] !== null) {
                                                        finalForm.append(key, formData[key]);
                                                    }
                                                }
                                                finalForm.append("source", `CHUNKED_${upload_id}_${token}_${hash}`);
                                                finalForm.append("type", "chunked");
                                                CHV.fn.uploader.files[id].xhr.open("POST", PF.obj.config.json_api, true);
                                                CHV.fn.uploader.files[id].xhr.setRequestHeader("Accept", "application/json");
                                                CHV.fn.uploader.files[id].xhr.send(finalForm);
                                                resolve();
                                            } else {
                                                launchNext();
                                            }
                                        })
                                        .catch(() => {
                                            running--;
                                            reject();
                                        });
                                }
                            }
                            launchNext();
                        });
                    }

                    runParallelUploads();
                } else {
                    const handler = CHV.fn.uploader.files[id].xhr.onreadystatechange;
                    let responseJSON;
                    try {
                        responseJSON = JSON.parse(xhrInit.responseText);
                    } catch (e) {
                        responseJSON = {
                            error: {
                                message: 'Error',
                                type: 'Error',
                            }
                        };
                    }
                    const mockXHR = {
                        status: xhrInit.status || 400,
                        readyState: 4,
                        responseText: xhrInit.responseText,
                        response: JSON.stringify(responseJSON),
                        onreadystatechange: function () {
                            if (typeof handler === "function") {
                                handler.call(this);
                            }
                        }
                    };
                    CHV.fn.uploader.files[id].xhr = mockXHR;
                    CHV.fn.uploader.files[id].xhr.onreadystatechange();
                }
            };
            // Serialize chunkedUpload object to x-www-form-urlencoded
            const params = Object.keys(chunkedUpload)
                .map(k => encodeURIComponent(k) + "=" + encodeURIComponent(chunkedUpload[k]))
                .join("&");
            xhrInit.send(params);
        } else {
            this.files[id].xhr.open("POST", PF.obj.config.json_api, true);
            this.files[id].xhr.setRequestHeader("Accept", "application/json");
            this.files[id].xhr.send(form);
        }
    },

    itemLoading: function ($queue_item) {
        PF.fn.loading.inline($(".progress", $queue_item), {
            color: "#FFF",
            size: "normal",
            center: true,
            position: "absolute",
            shadow: true,
        });
        $("[data-action=cancel], [data-action=edit]", $queue_item).hide();
    },

    displayResults: function () {
        CHV.fn.uploader.isUploading = false;

        var group_result = "[data-group=upload-result][data-result=%RESULT%]",
            result_types = ["error", "mixed", "success"],
            results = {};

        for (var i = 0; i < result_types.length; i++) {
            results[result_types[i]] = group_result.replace(
                "%RESULT%",
                result_types[i]
            );
        }

        if (Object.size(this.results.error) > 0) {
            var error_files = [];
            for (var i in this.results.error) {
                if (typeof this.results.error[i] !== "object") continue;
                error_files[i] = this.results.error[i].error.message;
            }
            if (error_files.length > 0) {
                $(this.selectors.failed_result).html(
                    "<li>" + error_files.join("</li><li>") + "</li>"
                );
            }
        } else {
            $(results.error, this.selectors.root).hide();
        }
        if (!window.opener &&
            CHV.obj.config.upload.moderation == 0 &&
            CHV.obj.config.upload.redirect_single_upload &&
            Object.size(this.results.success) == 1 &&
            Object.size(this.results.error) == 0
        ) {
            window.location.href = this.results.success[Object.keys(this.results.success)[0]]
                .image.path_viewer;
            return false;
        }

        $("[data-text=queue-progress]", this.selectors.root).text(100);
        $("[data-group=uploading]", this.selectors.root).hide();

        $(this.selectors.root)
            .removeClass("queueUploading queueHasResults")
            .addClass("queueCompleted");

        $(this.selectors.queue).addClass(
            this.selectors.queue_complete.substring(1)
        );

        // Append the embed codes
        if (
            Object.size(this.results.success) > 0 &&
            $("[data-group=upload-result] textarea", this.selectors.root).exists()
        ) {
            CHV.fn.fillEmbedCodes(
                this.results.success,
                CHV.fn.uploader.selectors.root,
                "val"
            );
        }

        if (
            Object.size(this.results.success) > 0 &&
            Object.size(this.results.error) > 0
        ) {
            $(results.mixed + ", " + results.success, this.selectors.root).show();
        } else if (Object.size(this.results.success) > 0) {
            $(results.success, this.selectors.root).show();
        } else if (Object.size(this.results.error) > 0) {
            $(results.error, this.selectors.root).show();
        }

        if ($(results.success, this.selectors.root).is(":visible")) {
            $(results.success, this.selectors.root)
                .find("[data-group^=user], [data-group=guest]")
                .hide();
            $(results.success, this.selectors.root)
                .find(
                    "[data-group=" + (PF.fn.is_user_logged() ? "user" : "guest") + "]"
                )
                .show();
            var firstKey = Object.keys(this.results.success)[0];
            var firstImage = this.results.success[firstKey].image;
            if (firstImage.album || firstImage.user) {
                var albums = [];
                for (var key in this.results.success) {
                    var image = this.results.success[key].image;
                    if (
                        image.album &&
                        !!image.album.id_encoded &&
                        albums.indexOf(image.album.id_encoded) == -1
                    ) {
                        albums.push(image.album.id_encoded);
                    }
                }
                var targetAlbum = {
                    link: null,
                    text: null,
                };

                if (albums.length <= 1 && firstImage.album) {
                    targetAlbum.link = firstImage.album.url;
                    targetAlbum.text = firstImage.album.name;
                } else if (albums.length <= 1) {
                    targetAlbum.link = firstImage.user.url;
                    targetAlbum.text = firstImage.user.name_short || firstImage.user.username;
                } else {
                    targetAlbum.link = this.results.success[
                        firstKey
                    ].image.user.url_albums;
                    targetAlbum.text = PF.fn._s(
                        "%s's Albums",
                        this.results.success[firstKey].image.user.name_short_html
                    );
                }

                $("[data-text=upload-target]", this.selectors.root).text(
                    targetAlbum.text
                );
                $("[data-link=upload-target]", this.selectors.root).attr(
                    "href",
                    targetAlbum.link
                );

                if (PF.fn.is_user_logged()) {
                    var show_user_stuff = albums.length > 0 ? "album" : "stream";
                    $(
                        "[data-group=user-" + show_user_stuff + "]",
                        this.selectors.root
                    ).show();
                }
            }
        }

        this.boxSizer();
        this.queueStatus = "done";
        if (
            window.opener &&
            typeof CHV.obj.opener.uploadPlugin[window.name] !== typeof undefined
        ) {
            $('[data-action="copy"]', this.selectors.root).remove();
            if (CHV.obj.opener.uploadPlugin[window.name].autoInsert) {
                var targetSel = CHV.obj.opener.uploadPlugin[window.name].autoInsert;
                var $target = $(
                    ':input[name="'
                    + targetSel
                    + '"]'
                    ,
                    CHV.fn.uploader.selectors.root
                );
                var value = $target.val();
                if (value) {
                    window.opener.postMessage({
                        id: window.name,
                        message: value,
                    },
                        "*"
                    );
                    if(CHV.obj.opener.uploadPlugin[window.name].autoClose) {
                        window.close();
                    }
                }
            }
        } else {
            $('[data-action="openerPostMessage"]', this.selectors.root).remove();
        }
    },
};

$.extend(CHV.fn.uploader, $.extend(true, {}, CHV.obj.uploaderReset));

CHV.fn.fillEmbedCodes = function (elements, parent, fn, encoded) {
    if (typeof fn == "undefined") {
        fn = "val";
    }
    if (fn === "html") {
        fn = "text";
    }
    var decoder = document.createElement("textarea");
    var decode = function (value) {
        value = value == null ? "" : String(value);
        if (!encoded) {
            return value;
        }
        decoder.innerHTML = value;
        return decoder.value;
    };
    var encode = function (value) {
        return value
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;")
            .replaceAll('"', "&quot;")
            .replaceAll("'", "&#039;");
    };
    var embed_tpl = CHV.fn.uploader.selectors.root == parent ? "embed_upload_tpl" : "embed_share_tpl";
    var hasFrame = false;
    var hasMedium = false;
    var hasThumb = false;
    $.each(elements, function (key, value) {
        if (typeof value == typeof undefined) return;
        var image = "id_encoded" in value ? value : value.image;
        var flatten_image = image.flatten();
        let itemHasFrame = image.frame?.url != null;
        let itemHasMedium = image.medium?.url != null;
        let itemHasThumb = image.thumb?.url != null;
        if(itemHasFrame) {
            hasFrame = true;
        }
        if(itemHasMedium) {
            hasMedium = true;
        }
        if(itemHasThumb) {
            hasThumb = true;
        }
        $.each(CHV.obj[embed_tpl], function (key, value) {
            $.each(value.options, function (k, v) {
                if(!itemHasFrame && k.includes('-frame')) {
                    return;
                }
                if(!itemHasMedium && k.includes('-medium')) {
                    return;
                }
                if(!itemHasThumb && k.includes('-thumb')) {
                    return;
                }
                var $embed = $("textarea[name=" + k + "]", parent);
                var template = v.template;
                if(typeof template === 'object' && template.hasOwnProperty(flatten_image["type"])
                ) {
                    template = template[flatten_image["type"]]
                }
                if(flatten_image["type"] !== "video") {
                    template = template.replaceAll("%URL_FRAME%", "");
                }
                var isHtml = k.includes("html");
                for (var i in flatten_image) {
                    if (!flatten_image.hasOwnProperty(i)) {
                        continue;
                    }
                    var replacement = decode(flatten_image[i]).trim();
                    if (isHtml) {
                        replacement = encode(replacement);
                    }
                    template = template.replaceAll(
                        "%" + i.toUpperCase() + "%",
                        function () {
                            return replacement;
                        }
                    );
                }
                let useWhitespace = $embed.data("size") == "thumb" && k !== "thumb-links";
                $embed[fn](
                    $embed.val() +
                    template +
                    (useWhitespace ? " " : "\n")
                );
            });
        });
    });
    $("option[value*=-frame]", parent).prop("disabled", !hasFrame);
    $("option[value*=-medium]", parent).prop("disabled", !hasMedium);
    $("option[value*=-thumb]", parent).prop("disabled", !hasThumb);
    $.each(CHV.obj[embed_tpl], function (key, value) {
        $.each(value.options, function (k, v) {
            var $embed = $("textarea[name=" + k + "]", parent);
            $embed[fn]($.trim($embed.val()));
        });
    });
};

CHV.fn.resource_privacy_toggle = function (privacy) {
    CHV.obj.resource.privacy = privacy;
    if (!privacy) privacy = "public";
    $("[data-content=privacy-private]").hide();
    if (privacy !== "public") {
        $("[data-content=privacy-private]").show();
    }
};

CHV.fn.submit_create_album = function () {
    var $modal = $(PF.obj.modal.selectors.root);
    if ($("[name=form-album-name]", $modal).val() == "") {
        PF.fn.growl.call(
            PF.fn._s("You must enter the album name.")
        );
        $("[name=form-album-name]", $modal).highlight();
        return false;
    }
    PF.obj.modal.form_data = {
        action: "create-album",
        type: "album",
        owner: CHV.obj.resource.user.id,
        album: {
            parent_id: $("[name=form-album-parent-id]", $modal).val(),
            name: $("[name=form-album-name]", $modal).val(),
            description: $("[name=form-album-description]", $modal).val(),
            privacy: $("[name=form-privacy]", $modal).val(),
            password: $("[name=form-privacy]", $modal).val() == "password" ?
                $("[name=form-album-password]", $modal).val() : null,
            new: true,
        },
    };
    return true;
};
CHV.fn.complete_create_album = {
    success: function (XHR) {
        var response = XHR.responseJSON.album;
        window.location = response.url;
    },
    error: function (XHR) {
        var response = XHR.responseJSON;
        PF.fn.growl.call(PF.fn._s(response.error.message));
    },
};

CHV.fn.submit_upload_edit = function () {
    var $modal = $(PF.obj.modal.selectors.root),
        new_album = false;

    if (
        $("[data-content=form-new-album]", $modal).is(":visible") &&
        $("[name=form-album-name]", $modal).val() == ""
    ) {
        PF.fn.growl.call(
            PF.fn._s("You must enter the album name.")
        );
        $("[name=form-album-name]", $modal).highlight();
        return false;
    }

    if ($("[data-content=form-new-album]", $modal).is(":visible")) {
        new_album = true;
    }

    PF.obj.modal.form_data = {
        action: new_album ? "create-album" : "move",
        type: "images",
        album: {
            ids: $.map(CHV.fn.uploader.results.success, function (v) {
                return v.image.id_encoded;
            }),
            new: new_album,
        },
    };

    if (new_album) {
        PF.obj.modal.form_data.album.name = $(
            "[name=form-album-name]",
            $modal
        ).val();
        PF.obj.modal.form_data.album.description = $(
            "[name=form-album-description]",
            $modal
        ).val();
        PF.obj.modal.form_data.album.privacy = $(
            "[name=form-privacy]",
            $modal
        ).val();
        if (PF.obj.modal.form_data.album.privacy == "password") {
            PF.obj.modal.form_data.album.password = $(
                "[name=form-album-password]",
                $modal
            ).val();
        }
    } else {
        PF.obj.modal.form_data.album.id = $("[name=form-album-id]", $modal).val();
    }

    return true;
};
CHV.fn.complete_upload_edit = {
    success: function (XHR) {
        var response = XHR.responseJSON.album;
        window.location = response.url;
    },
    error: function (XHR) {
        var response = XHR.responseJSON;
        PF.fn.growl.call(PF.fn._s(response.error.message));
    },
};

CHV.fn.before_image_edit = function () {
    var $modal = $("[data-ajax-deferred='CHV.fn.complete_image_edit']");
    $("[data-content=form-new-album]", $modal).hide();
    $("#move-existing-album", $modal).show();
};
CHV.fn.submit_image_edit = function () {
    var $modal = $(PF.obj.modal.selectors.root),
        new_album = false;

    if (
        $("[data-content=form-new-album]", $modal).is(":visible") &&
        $("[name=form-album-name]", $modal).val() == ""
    ) {
        PF.fn.growl.call(
            PF.fn._s("You must enter the album name.")
        );
        $("[name=form-album-name]", $modal).highlight();
        return false;
    }

    if ($("[data-content=form-new-album]", $modal).is(":visible")) {
        new_album = true;
    }

    PF.obj.modal.form_data = {
        action: "edit",
        edit: "image",
        editing: {
            id: CHV.obj.resource.id,
            tags: $("[name=form-image-tags]", $modal).val() || "",
            category_id: $("[name=form-category-id]", $modal).val() || null,
            title: $("[name=form-image-title]", $modal).val() || null,
            description: $("[name=form-image-description]", $modal).val() || null,
            nsfw: $("[name=form-nsfw]", $modal).prop("checked") ? 1 : 0,
            new_album: new_album,
        },
    };

    if (new_album) {
        PF.obj.modal.form_data.editing.album_privacy = $(
            "[name=form-privacy]",
            $modal
        ).val();
        if (PF.obj.modal.form_data.editing.album_privacy == "password") {
            PF.obj.modal.form_data.editing.album_password = $(
                "[name=form-album-password]",
                $modal
            ).val();
        }
        PF.obj.modal.form_data.editing.album_name = $(
            "[name=form-album-name]",
            $modal
        ).val();
        PF.obj.modal.form_data.editing.album_description = $(
            "[name=form-album-description]",
            $modal
        ).val();
    } else {
        PF.obj.modal.form_data.editing.album_id = $(
            "[name=form-album-id]",
            $modal
        ).val();
    }

    return true;
};
CHV.fn.complete_image_edit = {
    success: function (XHR) {
        var response = XHR.responseJSON.image;
        var album = response.album || {};
        var albumIdEncoded = album.id_encoded || "";

        // Detect album change
        if (CHV.obj.image_viewer.album.id_encoded !== albumIdEncoded) {
            CHV.obj.image_viewer.album.id_encoded = albumIdEncoded;
            var slice = {
                html: album.slice && album.slice.html ? album.slice.html : null,
                prev: album.slice && album.slice.prev ? album.slice.prev : null,
                next: album.slice && album.slice.next ? album.slice.next : null,
            };
            $("[data-content=album-slice]").html(slice.html);
            $("[data-content=album-panel-title]")[slice.html ? "show" : "hide"]();
            $("a[data-action=prev]").attr("href", slice.prev);
            $("a[data-action=next]").attr("href", slice.next);
            $("a[data-action]", ".image-viewer-navigation").each(function () {
                $(this)[
                    typeof $(this).attr("href") == "undefined" ?
                        "addClass" :
                        "removeClass"
                ]("hidden");
            });
        }

        CHV.fn.resource_privacy_toggle(album.privacy);

        $.each(["description", "title"], function (i, v) {
            var $obj = $("[data-text=image-" + v + "]");
            $obj.html(
                v === "description"
                    ? (response.description_html || PF.fn._s("No description provided."))
                    : PF.fn.nl2br(PF.fn.htmlEncode(response[v]))
            );
            if ($obj.html() !== "") {
                $obj.show();
            }
        });

        var tagTemplate = $('[data-template=tag]').html();
        var tags = response.tags;
        var tagsHtml = "";
        $.each(tags, function (i, v) {
            tagsHtml += tagTemplate
                .replaceAll("%url", v.url)
                .replaceAll("%tag", v.name_safe_html);
        });
        $("[data-content=tags]")
            .attr("data-count", tags.length)
            .find('.tag').remove();
        $("[data-content=tags]").append(tagsHtml);

        CHV.fn.common.updateDoctitle(response.title);
        CHV.fn.list_editor.addAlbumtoModals(album);
        var $modal = $("[data-submit-fn='CHV.fn.submit_image_edit']");
        $.each(["description", "name", "password"], function (i, v) {
            var $input = $("[name=form-album-" + v + "]", $modal);
            if ($input.is("textarea")) {
                $input.val("").html("");
            } else {
                $input.val("").attr("value", "");
            }
        });
        $("[name=form-privacy] option", $modal).each(function () {
            $(this).removeAttr("selected");
        });
        $("[data-combo-value=password]", $modal).hide();

        // Select the album
        $("[name=form-album-id]", $modal).find("option").removeAttr("selected");
        $("[name=form-album-id]", $modal)
            .find('[value="' + albumIdEncoded + '"]')
            .attr("selected", true);
    },
};

CHV.fn.albumEdit = {
    before: function () {
        var modal_source = "[data-before-fn='CHV.fn.albumEdit.before']";
        $("[data-action=album-switch]", modal_source).remove();
        var $enableCta = $(CHV.fn.ctaForm.selectors.enable, modal_source);
        CHV.fn.ctaForm.destroy();
        if(CHV.fn.ctaForm.enable) {
            $enableCta.prop("checked", true).trigger("change");
        }
    },
    load: function() {
        var $enableCta = $(CHV.fn.ctaForm.selectors.enable, PF.obj.modal.selectors.root);
        if($enableCta.is(":checked")) {
            $enableCta.prop("checked", true).trigger("change");
        }
    },
    submit: function() {
        var $modal = $(PF.obj.modal.selectors.root);
        if (!$("[name=form-album-name]", $modal).val()) {
            PF.fn.growl.call(
                PF.fn._s("You must enter the album name.")
            );
            $("[name=form-album-name]", $modal).highlight();
            return false;
        }
        PF.obj.modal.form_data = {
            action: "edit",
            edit: "album",
            editing: {
                id: CHV.obj.resource.id,
                name: $("[name=form-album-name]", $modal).val(),
                privacy: $("[name=form-privacy]", $modal).val(),
                description: $("[name=form-album-description]", $modal).val(),
                cta_enable: + CHV.fn.ctaForm.enable,
                cta: JSON.stringify(CHV.fn.ctaForm.array),
            },
        };
        if (PF.obj.modal.form_data.editing.privacy == "password") {
            PF.obj.modal.form_data.editing.password = $(
                "[name=form-album-password]",
                $modal
            ).val();
        }

        return true;
    },
    complete: {
        success: function (XHR) {
            var album = XHR.responseJSON.album;
            $("[data-text=album-name]").html(PF.fn.htmlEncode(album.name));
            $("[data-text=album-description]").html(album.description_html || "");
            CHV.fn.resource_privacy_toggle(album.privacy);
            var stock = CHV.obj.resource.type;
            CHV.obj.resource.type = null;
            CHV.fn.list_editor.updateItem($(PF.obj.listing.selectors.list_item, PF.obj.listing.selectors.content_listing_visible), XHR.responseJSON);
            CHV.obj.resource.type = stock;
            $("[data-modal]").each(function () {
                $('option[value="' + album.id_encoded + '"]', this).text(
                    album.name +
                    (album.privacy !== "public" ? " (" + PF.fn._s("private") + ")" : "")
                );
            });
            CHV.fn.common.updateDoctitle(album.name);
            CHV.fn.ctaButtons.render(album.cta_html);
        },
    },
};

CHV.fn.category = {
    formFields: ["name", "url_key", "description"],
    validateForm: function (id) {
        var id = id || CHV.fn.category.edit.id || undefined;
        var modal = PF.obj.modal.selectors.root,
            used_url_key = false;
        if (!CHV.fn.common.validateForm(modal)) {
            return false;
        }
        if (Object.size(CHV.obj.categories) > 0) {
            $.each(CHV.obj.categories, function (i, v) {
                if (typeof id !== "undefined" && v.id == id) return true;
                if (v.url_key == $("[name=url_key]", modal).val()) {
                    used_url_key = true;
                    return false;
                }
            });
        }
        if (used_url_key) {
            let input = $("[name=url_key]", modal).get(0);
            input.setCustomValidity(PF.fn._s("Category URL key already being used."));
            input.reportValidity();

            return false;
        }

        return true;
    },
    edit: {
        before: function (e) {;
            var $this = $(e.target),
                id = $this.data("category-id"),
                category = CHV.obj.categories[id],
                modal_source = "[data-modal=" + $this.data("target") + "]";
            $.each(CHV.fn.category.formFields, function (i, v) {
                var i = v,
                    v = category[v],
                    $input = $("[name=" + i + "]", modal_source);
                if ($input.is("textarea")) {
                    $input.html(PF.fn.htmlEncode(v));
                } else {
                    $input.attr("value", v);
                }
            });
            CHV.fn.category.edit.id = id;
        },
        submit: function () {
            var modal = PF.obj.modal.selectors.root;
            if (!CHV.fn.category.validateForm()) {
                return false;
            }
            PF.obj.modal.form_data = {};
            $.each(CHV.fn.category.formFields, function (i, v) {
                PF.obj.modal.form_data[v] = $(
                    "[name=" + v + "]",
                    modal
                ).val() || null;
            });

            return true;
        },
        complete: {
            success: function (XHR) {
                var category = XHR.responseJSON,
                    parent = "[data-content=category]",
                    parentId = "[data-category-id=" + category.id + "]";
                var parent = parent + parentId;
                $.each(category, function (i, v) {
                    $("[data-content=category-" + i + "]", parent).each(function () {
                        $(this).html(CHV.fn.common.richTextField(this, i, v));
                    });
                });
                $("[data-link=category-url]", parent).each(function(){
                    $(this).attr("href", category.url)
                });
                CHV.obj.categories[category.id] = category;
            },
        },
    },
    delete: {
        before: function (e) {
            var $this = $(e.target);
            CHV.fn.category.delete.id = $this.data("category-id");
            var category = CHV.obj.categories[CHV.fn.category.delete.id];
            $this.attr(
                "data-confirm",
                $this.attr("data-confirm").replace("%s", '"' + PF.fn.htmlEncode(category.name) + '"')
            );
        },
        submit: function (id) {
            CHV.fn.category.delete.id = id;
            PF.obj.modal.form_data = {};
            return true;
        },
        complete: {
            success: function () {
                var id = CHV.fn.category.delete.id;
                $("[data-content=category][data-category-id=" + id + "]").remove();
                delete CHV.obj.categories[id];
                PF.fn.growl.call(PF.fn._s("The %s has been deleted.", PF.fn._s("category")));
            },
        },
    },
    add: {
        before: function(e) {
            if(
                CHV.obj.service_limits.CHEVERETO_MAX_CATEGORIES !== 0
                && (Object.size(CHV.obj.categories) + 1) > CHV.obj.service_limits.CHEVERETO_MAX_CATEGORIES
            ) {
                PF.fn.growl.call(
                    "Maximum number of %t% reached (limit %s%)."
                    .replace("%t%", PF.fn._s('Categories'))
                    .replace("%s%", CHV.obj.service_limits.CHEVERETO_MAX_CATEGORIES)
                );

                return false;
            }
        },
        submit: function () {
            var modal = PF.obj.modal.selectors.root;
            if (!CHV.fn.category.validateForm()) {
                return false;
            }
            PF.obj.modal.form_data = {};
            $.each(CHV.fn.category.formFields, function (i, v) {
                if (v == "id") return;
                PF.obj.modal.form_data[v] = $(
                    "[name=" + v + "]",
                    modal
                ).val() || null;
            });

            return true;
        },
        complete: {
            success: function (XHR) {
                var category = XHR.responseJSON,
                    list = "[data-content=dashboard-categories-list]",
                    html = $("[data-content=category-dashboard-template]").html();
                $.each(category, function (i, v) {
                    if (i === "description") {
                        v = PF.fn.htmlEncode(PF.fn.htmlToText(v));
                    }
                    html = html.replace(
                        new RegExp("%" + i.toUpperCase() + "%", "g"),
                        v ? v : ""
                    );
                });
                $(list).append(html);
                if (Object.size(CHV.obj.categories) == 0) {
                    CHV.obj.categories = {};
                }
                CHV.obj.categories[category.id] = category;
                PF.fn.growl.call(
                    PF.fn._s("Category %s added.", '"' + category.name + '"')
                );
            },
        },
    },
};

CHV.fn.tag = {
    formFields: ["name", "description"],
    validateForm: function () {
        var modal = PF.obj.modal.selectors.root;
        if (!CHV.fn.common.validateForm(modal)) {
            return false;
        }

        return true;
    },
    edit: {
        before: function (e) {
            var $this = $(e.target),
                id = $this.data("tag-id") || $this.closest("[data-tag-id]").data("tag-id"),
                tag = CHV.obj.tags[id],
                modal_source = "[data-modal=" + $this.data("target") + "]";
            $.each(CHV.fn.tag.formFields, function (i, v) {
                var i = v,
                    v = tag[v],
                    $input = $("[name=" + i + "]", modal_source);
                if ($input.is("textarea")) {
                    $input.html(PF.fn.htmlEncode(v));
                } else {
                    $input.attr("value", v);
                }
            });
        },
        submit: function () {
            var modal = PF.obj.modal.selectors.root;
            if (!CHV.fn.tag.validateForm()) {
                return false;
            }
            PF.obj.modal.form_data = {};
            $.each(CHV.fn.tag.formFields, function (i, v) {
                PF.obj.modal.form_data[v] = $(
                    "[name=" + v + "]",
                    modal
                ).val();
            });

            return true;
        },
        complete: {
            success: function (XHR) {
                var tag = XHR.responseJSON,
                    parent = "[data-content=tag]",
                    parentId = "[data-tag-id=" + tag.id + "]";
                var parent = parent + parentId;
                $.each(tag, function (i, v) {
                    $("[data-content=tag-" + i + "]", parent).each(function () {
                        $(this).html(CHV.fn.common.richTextField(this, i, v));
                    });
                });
                $("[data-link=tag-url]", parent).each(function(){
                    $(this).attr("href", tag.url)
                });
                CHV.obj.tags[tag.id] = tag;
            },
        },
    },
    delete: {
        before: function (e) {
            var $this = $(e.target),
                id = $this.data("tag-id") || $this.closest("[data-tag-id]").data("tag-id"),
                tag = CHV.obj.tags[id];
            $this.attr(
                "data-confirm",
                $this.attr("data-confirm").replace("%s", '"' + PF.fn.htmlEncode(tag.name) + '"')
            );
        },
        submit: function (id) {
            CHV.fn.tag.delete.id = id;
            PF.obj.modal.form_data = {};
            return true;
        },
        complete: {
            success: function (XHR) {
                var id = CHV.fn.tag.delete.id;
                delete CHV.obj.tags[id];
                PF.fn.growl.call(PF.fn._s("The %s has been deleted.", PF.fn._n("tag", "tags", 1)));
            },
        },
    },
};

CHV.fn.ip_ban = {
    formFields: ["id", "ip", "expires", "message"],
    validateForm: function (id) {
        var modal = PF.obj.modal.selectors.root,
            submit = true,
            already_banned = false,
            ip = $("[name=form-ip_ban-ip]", modal).val();

        if (!CHV.fn.common.validateForm(modal)) {
            return false;
        }

        if (
            $("[name=form-ip_ban-expires]", modal).val() !== "" &&
            /^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/.test(
                $("[name=form-ip_ban-expires]", modal).val()
            ) == false
        ) {
            PF.fn.growl.call(PF.fn._s("Invalid expiration date."));
            $("[name=form-ip_ban-expires]", modal).highlight();
            return false;
        }

        if (Object.size(CHV.obj.ip_bans) > 0) {
            $.each(CHV.obj.ip_bans, function (i, v) {
                if (typeof id !== "undefined" && v.id == id) return true;
                if (v.ip == ip) {
                    already_banned = true;
                    return false;
                }
            });
        }
        if (already_banned) {
            PF.fn.growl.call(PF.fn._s("IP %s already banned.", ip));
            $("[name=form-ip_ban-ip]", modal).highlight();
            return false;
        }

        return true;
    },

    add: {
        submit: function () {
            var modal = PF.obj.modal.selectors.root;

            if (!CHV.fn.ip_ban.validateForm()) {
                return false;
            }

            PF.obj.modal.form_data = {
                action: "add-ip_ban",
                ip_ban: {},
            };
            $.each(CHV.fn.ip_ban.formFields, function (i, v) {
                if (v == "id") return;
                PF.obj.modal.form_data.ip_ban[v] = $(
                    "[name=form-ip_ban-" + v + "]",
                    modal
                ).val();
            });

            return true;
        },
        complete: {
            success: function (XHR) {
                var ip_ban = XHR.responseJSON.ip_ban,
                    list = "[data-content=dashboard-ip_bans-list]",
                    html = $("[data-content=ip_ban-dashboard-template]").html(),
                    replaces = {};

                if (typeof html !== "undefined") {
                    $.each(ip_ban, function (i, v) {
                        html = html.replace(
                            new RegExp("%" + i.toUpperCase() + "%", "g"),
                            v
                                ? PF.fn.htmlEncode(String(v))
                                    .replace(/"/g, "&quot;")
                                    .replace(/'/g, "&#039;")
                                    .replace(/\$/g, "$$$$")
                                : ""
                        );
                    });
                    $(list).append(html);
                }
                if (Object.size(CHV.obj.ip_bans) == 0) {
                    CHV.obj.ip_bans = {};
                }
                CHV.obj.ip_bans[ip_ban.id] = ip_ban;
                $("[data-content=ban_ip]").addClass("hidden");
                $("[data-content=banned_ip]").removeClass("hidden");
                PF.fn.growl.call(PF.fn._s("IP %s banned.", ip_ban.ip));
            },
            error: function (XHR) {
                // experimental
                var error = XHR.responseJSON.error;
                PF.fn.growl.call(PF.fn._s(error.message));
            },
        },
    },

    edit: {
        before: function (e) {
            var $this = $(e.target),
                id = $this.data("ip_ban-id"),
                target = CHV.obj.ip_bans[id],
                modal_source = "[data-modal=" + $this.data("target") + "]";
            $.each(CHV.fn.ip_ban.formFields, function (i, v) {
                var i = "form-ip_ban-" + v,
                    v = target[v],
                    $input = $("[name=" + i + "]", modal_source);
                if ($input.is("textarea")) {
                    $input.html(PF.fn.htmlEncode(v));
                } else {
                    $input.attr("value", v);
                }
            });
        },
        submit: function () {
            var modal = PF.obj.modal.selectors.root,
                id = $("[name=form-ip_ban-id]", modal).val();

            if (!CHV.fn.ip_ban.validateForm(id)) {
                return false;
            }

            PF.obj.modal.form_data = {
                action: "edit",
                edit: "ip_ban",
                editing: {},
            };
            $.each(CHV.fn.ip_ban.formFields, function (i, v) {
                PF.obj.modal.form_data.editing[v] = $(
                    "[name=form-ip_ban-" + v + "]",
                    modal
                ).val();
            });

            return true;
        },
        complete: {
            success: function (XHR) {
                var ip_ban = XHR.responseJSON.ip_ban,
                    parent = "[data-content=ip_ban][data-ip_ban-id=" + ip_ban.id + "]";

                $.each(ip_ban, function (i, v) {
                    $("[data-content=ip_ban-" + i + "]", parent).html(
                        PF.fn.htmlEncode(v)
                    );
                });
                CHV.obj.ip_bans[ip_ban.id] = ip_ban;
            },
            error: function (XHR) {
                var error = XHR.responseJSON.error;
                PF.fn.growl.call(PF.fn._s(error.message));
            },
        },
    },

    delete: {
        before: function (e) {
            var $this = $(e.target),
                id = $this.data("ip_ban-id"),
                ip_ban = CHV.obj.ip_bans[id];
            $this.attr(
                "data-confirm",
                $this.attr("data-confirm").replace("%s", ip_ban.ip)
            );
        },
        submit: function (id) {
            PF.obj.modal.form_data = {
                action: "delete",
                delete: "ip_ban",
                deleting: {
                    id: id,
                },
            };
            return true;
        },
        complete: {
            success: function (XHR) {
                var id = XHR.responseJSON.request.deleting.id;
                $("[data-content=ip_ban][data-ip_ban-id=" + id + "]").remove();
                delete CHV.obj.ip_bans[id];
            },
        },
    },
};

CHV.fn.storage = {
    formFields: [
        "name",
        "api_id",
        "bucket",
        "server",
        "service",
        "capacity_formatted",
        "region",
        "key",
        "secret",
        "url",
        "account_id",
        "account_name",
        "use_path_style_endpoint",
        "is_image",
        "is_video"
    ],
    calling: false,
    validateForm: function (parent) {
        var submit = true;
        $.each($(":input", parent), function (i, v) {
            if ($(this).is(":hidden")) {
                if ($(this).attr("required")) {
                    $(this).removeAttr("required").attr("data-required", 1);
                }
            } else {
                if ($(this).attr("data-required") == 1) {
                    $(this).attr("required", "required");
                }
            }
            if (
                $(this).is(":visible") &&
                $(this).val() == "" &&
                $(this).attr("required")
            ) {
                $(this).highlight();
                $("label", $(this).closest(".input-label")).shake();
                submit = false;
            }
        });
        if (!submit) {
            return false;
        }
        var $storage_capacity = $("[name=capacity_formatted]", parent),
            storage_capacity = $storage_capacity.val(),
            capacity_error_msg;
        if ($storage_capacity.is(":visible") && (storage_capacity !== "" || storage_capacity != "0")) {
            if (typeof storage_capacity.getBytes() == "undefined") {
                capacity_error_msg = PF.fn._s(
                    "Invalid storage capacity value. Make sure to use a valid format."
                );
            }
            if (capacity_error_msg) {
                $storage_capacity.get(0).setCustomValidity(capacity_error_msg);
                $storage_capacity.get(0).reportValidity();

                return false;
            }
        }
        return true;
    },
    toggleHttps: function (id) {
        this.toggleBool(id, "https");
    },
    toggleActive: function (id) {
        this.toggleBool(id, "active");
    },
    toggleBool: function (id, string) {
        if (this.calling) return;
        this.calling = true;
        var $root = $("[data-storage-id=" + id + "]"),
            $parent = $("[data-content=storage-" + string + "]", $root),
            $el = $("[data-checkbox]", $parent),
            checked = CHV.obj.storages[id]["is_" + string],
            toggle = checked == 0 ? 1 : 0,
            data = {};
        data["is_" + string] = Boolean(toggle);
        if (string == "https") {
            data.editing.url = CHV.obj.storages[id].url;
        }
        PF.fn.loading.fullscreen();
        $.ajax({
            // TODO: Move props to HTML
            url: PF.obj.config.base_url + "api/upload-storages/" + id,
            type: "PATCH",
            contentType: "application/json",
            data: JSON.stringify(data),
        }).always(function (data, status, XHR) {
            CHV.fn.storage.calling = false;
            PF.fn.loading.destroy("fullscreen");
            CHV.obj.storages[data.id] = data;
            CHV.fn.storage.toggleBoolDisplay($el, toggle);
        });
    },
    edit: {
        before: function (e) {
            if(typeof e === "object") {
                var $this = $(e.target),
                    id = $this.data("storage-id");
            } else {
                var id = e;
            }
            var storage = CHV.obj.storages[id];
            var combo = "[data-combo-value~=" + storage["api_id"] + "]";
            $.each(CHV.fn.storage.formFields, function (i, v) {
                var i = v,
                    v = storage[v],
                    $combo_input = $(combo + " [name=" + i + "]"),
                    $global_input = $("[name=" + i + "]"),
                    $input = $combo_input.exists() ? $combo_input : $global_input;
                $input.each(function() {
                    if ($(this).is("textarea")) {
                        $(this).html(PF.fn.htmlEncode(v));
                    } else if ($(this).is("input:checkbox")) {
                        $(this).prop("checked", v == 1);
                        $(this).attr("checked", v == 1);
                    } else if ($(this).is("select")) {
                        $("option", $(this)).removeAttr("selected");
                        $("option", $(this)).each(function () {
                            if ($(this).attr("value") == v) {
                                $(this).attr("selected", "selected");
                                return false;
                            }
                        });
                    } else {
                        $(this).attr("value", v);
                    }
                });
            });
            $("[data-combo-value]").addClass("soft-hidden");
            $(combo).removeClass("soft-hidden");
            CHV.fn.storage.prepareForm(storage["api_id"], true);
        },
        submit: function (e) {
            var modal = PF.obj.modal.selectors.root,
                id = $("[name=id]", modal).val(),
                used_url_key = false;

            if (!CHV.fn.storage.validateForm(PF.obj.modal.selectors.root)) {
                return false;
            }
            PF.obj.modal.form_data = {};
            $.each(CHV.fn.storage.formFields, function (i, v) {
                let sel, val;
                sel = "[name=" + v + "]";
                if ($(sel, modal).attr("type") !== "hidden") {
                    sel += ":visible";
                }
                val = $(sel, modal).val();
                if(v === 'api_id') {
                    val = Number(val);
                }
                if($(sel, modal).is("input:checkbox")) {
                    val = $(sel, modal).prop("checked");
                }
                PF.obj.modal.form_data[v] = val;
            });

            return true;
        },
        complete: {
            success: function (XHR) {
                var storage = XHR.responseJSON,
                    parent = "[data-content=storage][data-storage-id=" + storage.id + "]",
                    $el = $("[data-action=toggle-storage-https]", parent);
                $.each(storage, function (i, v) {
                    $("[data-content=storage-" + i + "]", parent).html(
                        PF.fn.htmlEncode(v)
                    );
                });
                CHV.obj.storages[storage.id] = storage;
                CHV.fn.storage.toggleBoolDisplay($el, storage["is_https"] == 1);
            },
            error: function (XHR) {
                var response = XHR.responseJSON,
                    message = response.title;
                PF.fn.growl.call({
                    message: message,
                    insertTo: "#fullscreen-modal-box #growl-placeholder",
                });
            },
        },
    },
    add: {
        before: function(e) {
            if(CHV.obj.service_limits.CHEVERETO_MAX_STORAGES !== 0
                && (Object.size(CHV.obj.storages) + 1) > CHV.obj.service_limits.CHEVERETO_MAX_STORAGES
            ) {
                PF.fn.growl.call(
                    "Maximum number of %t% reached (limit %s%)."
                    .replace("%t%", PF.fn._s('External storage'))
                    .replace("%s%", CHV.obj.service_limits.CHEVERETO_MAX_STORAGES)
                );

                return false;
            }
            var api_id = $("select[name=api_id]").prop("value");
            $.each(CHV.fn.storage.formFields, function (i, v) {
                if(v === 'api_id') {
                    return;
                }
                var i = v;
                var $input = $("[name=" + i + "]");
                $input.each(function() {
                     if($(this).is(":checkbox")) {
                        let checked = $(this).is('[data-checked="1"]');
                        if(checked) {
                            $(this).attr("checked", "checked");
                        } else {
                            $(this).removeAttr("checked");
                        }
                        $(this).prop("checked", checked);
                     } else {
                        $(this)
                            .val("")
                            .prop("value", "")
                            .attr("value", "");
                     }
                })
            });
            CHV.fn.storage.prepareForm(api_id, true);
        },
        submit: function () {
            if (!CHV.fn.storage.validateForm(PF.obj.modal.selectors.root)) {
                return false;
            }
            var modal = PF.obj.modal.selectors.root;
            PF.obj.modal.form_data = {};
            $.each(CHV.fn.storage.formFields, function (i, v) {
                let sel, val;
                sel = "[name=" + v + "]";
                if ($(sel, modal).attr("type") !== "hidden") {
                    sel += ":visible";
                }
                val = $(sel, modal).val();
                if(v === 'api_id') {
                    val = Number(val);
                }
                if($(sel, modal).is("input:checkbox")) {
                    val = $(sel, modal).prop("checked");
                }
                PF.obj.modal.form_data[v] = val;
            });

            return true;
        },
        complete: {
            success: function (XHR) {
                var storage = XHR.responseJSON,
                    list = "[data-content=dashboard-storages-list]",
                    html = $("[data-content=storage-dashboard-template]").html(),
                    replaces = {};

                $.each(storage, function (i, v) {
                    var upper = i.toUpperCase();
                    if (i == "is_https" || i == "is_active") {
                        var v = CHV.obj.storageTemplate.icon
                            .replace("%TITLE%", CHV.obj.storageTemplate.messages[i])
                            .replace("%ICON%", CHV.obj.storageTemplate.checkboxes[Number(v)])
                            .replace("%PROP%", i.replace("is_", ""));
                    }
                    html = html.replace(new RegExp("%" + upper + "%", "g"), v ? v : "");
                });

                $(list).append(html);

                PF.fn.bindtipTip($("[data-storage-id=" + storage.id + "]"));

                if (CHV.obj.storages.length == 0) {
                    CHV.obj.storages = {};
                }
                CHV.obj.storages[storage.id] = storage;
            },
            error: function (XHR) {
                var response = XHR.responseJSON,
                    message = response.title;
                PF.fn.growl.call({
                    message: message,
                    insertTo: "#fullscreen-modal-box #growl-placeholder",
                });
            },
        },
    },
    delete: {
        before: function (e) {
            var $this = $(e.target),
                id = $this.data("storage-id"),
                storage = CHV.obj.storages[id];
            $this.attr(
                "data-confirm",
                $this.attr("data-confirm").replace("%s", '"' + storage.name + '"' + " (ID " + storage.id + ")" )
            );
        },
        submit: function (id) {
            CHV.fn.storage.delete.id = id;
            PF.obj.modal.form_data = {};
            return true;
        },
        complete: {
            success: function (XHR) {
                var id = CHV.fn.storage.delete.id;
                $("[data-content=storage][data-storage-id=" + id + "]").remove();
                delete CHV.obj.storages[id];
            },
            error: function (XHR) {
                PF.fn.growl.call(
                    XHR.responseJSON.title
                );
            }
        }
    },
    toggleBoolDisplay: function ($el, toggle) {
        var icons = {
            0: $el.data("unchecked-icon"),
            1: $el.data("checked-icon"),
        };
        $el.removeClass(icons[0] + " " + icons[1]).addClass(icons[toggle ? 1 : 0]);
    },
    prepareForm: function(api_id, trigger) {
        var combo = "[data-combo-value~=" + api_id + "]";
        var trigger = typeof trigger !== "undefined" ? trigger : false;
        $(":input", "[data-combo-value]").each(function() {
            if($(this).attr("disabled") && !$(this).is("[data-hide-disabled]")) {
                return;
            }
            const name = $(this).attr("data-name")
                ? $(this).attr("data-name")
                : $(this).attr("name");
            $(this).prop("disabled", true);
            $(this).attr("data-hide-disabled", 1);
            $(this).attr("data-name", name);
            $(this).removeAttr("name");
        });
        $(":input", combo).each(function() {
            if(!$(this).is("[data-hide-disabled]")) {
                return;
            }
            const name = $(this).attr("data-name");
            $(this).prop("disabled", false);
            $(this).removeAttr("data-hide-disabled");
            $(this).attr("name", name);
        });
        if(trigger) {
            setTimeout(function() {
                $("#form-storage-api_id").trigger("change");
            }, 1);
        }
    }
};

CHV.fn.common = {
    // Display HTML for a resource field, description is rich text (plain text in lists)
    richTextField: function (element, field, value) {
        if (field !== "description") {
            return PF.fn.htmlEncode(value);
        }
        if ($(element).closest("[data-content=dashboard-categories-list]").exists()) {
            return PF.fn.htmlEncode(PF.fn.htmlToText(value));
        }
        return PF.fn.richText.toSafeHtml(value);
    },
    validateForm: function (modal) {
        if (typeof modal == "undefined") {
            var modal = PF.obj.modal.selectors.root;
        }
        var submit = true;
        $.each($(":input:visible", modal), function (i, v) {
            if ($(this).val() == "" && $(this).attr("required")) {
                $(this).highlight();
                submit = false;
            }
        });
        if (!submit) {
            return false;
        }

        return true;
    },
    updateDoctitle: function (pre_doctitle) {
        if (typeof CHV.obj.page_info !== typeof undefined) {
            CHV.obj.page_info.pre_doctitle = pre_doctitle;
            CHV.obj.page_info.doctitle =
                CHV.obj.page_info.pre_doctitle + CHV.obj.page_info.pos_doctitle;
            document.title = CHV.obj.page_info.doctitle;
        }
    },
};

CHV.fn.user = {
    add: {
        before: function() {
            if(CHV.obj.service_limits.CHEVERETO_MAX_USERS !== 0
                && (CHV.obj.stat_totals.users + 1) > CHV.obj.service_limits.CHEVERETO_MAX_USERS
            ) {
                PF.fn.growl.call(
                    "Maximum number of %t% reached (limit %s%)."
                    .replace("%t%", PF.fn._s('Users'))
                    .replace("%s%", CHV.obj.service_limits.CHEVERETO_MAX_USERS)
                );

                return false;
            }
        },
        submit: function () {
            var $modal = $(PF.obj.modal.selectors.root),
                submit = true;
            $.each($(":input", $modal), function (i, v) {
                if ($(this).val() == "" && $(this).attr("required")) {
                    $(this).highlight();
                    submit = false;
                }
            });
            if (!submit) {
                return false;
            }
            PF.obj.modal.form_data = {
                action: "add-user",
                user: {
                    username: $("[name=form-username]", $modal).val(),
                    email: $("[name=form-email]", $modal).val(),
                    password: $("[name=form-password]", $modal).val(),
                    role: $("[name=form-role]", $modal).val(),
                },
            };

            return true;
        },
        complete: {
            success: function (XHR) {
                var response = XHR.responseJSON;
                PF.fn.growl.call(
                    PF.fn._s(response.success.message)
                );
            },
            error: function (XHR) {
                var response = XHR.responseJSON;
                PF.fn.growl.call(
                    PF.fn._s(response.error.message)
                );
            },
        },
    },
    delete: {
        submit: function () {
            PF.obj.modal.form_data = {
                action: "delete",
                delete: "user",
                owner: CHV.obj.resource.user.id,
                deleting: CHV.obj.resource.user,
            };
            return true;
        },
    },
    ban: {
        submit: function () {
            PF.obj.modal.form_data = {
                action: "ban",
                ban: "user",
                banning: CHV.obj.resource.user.id,
            };
            return true;
        },
        success: function () {

        }
    }
};

CHV.fn.submit_resource_approve = function () {
    PF.obj.modal.form_data = {
        action: "approve",
        approve: CHV.obj.resource.type,
        from: "resource",
        owner: typeof CHV.obj.resource.user !== "undefined" ?
            CHV.obj.resource.user.id : null,
        approving: CHV.obj.resource,
    };
    return true;
};
CHV.fn.complete_resource_approve = {
    success: function (XHR) {
        $("body").fadeOut("normal", function () {
            document.location.replace(CHV.obj.resource.url.addURLParameterNoCache());
        });
    },
};

CHV.fn.submit_resource_delete = function () {
    PF.obj.modal.form_data = {
        action: "delete",
        delete: CHV.obj.resource.type,
        from: "resource",
        owner: typeof CHV.obj.resource.user !== "undefined" ?
            CHV.obj.resource.user.id : null,
        deleting: CHV.obj.resource,
    };
    return true;
};
CHV.fn.complete_resource_delete = {
    success: function (XHR) {
        $("body").fadeOut("normal", function () {
            document.location.replace(CHV.obj.resource.url.addURLParameterNoCache());
        });
    },
};

CHV.fn.list_editor = {
    blink: function ($target) {
        $target.addClass('ui-selecting');
        setTimeout(function () {
            $target.removeClass('ui-selecting');
        }, 200);
    },
    selectionCount: function () {
        var $content_listing = $(PF.obj.listing.selectors.content_listing);
        $content_listing.each(function () {
            var all_count = $(PF.obj.listing.selectors.list_item, this).length;
            var listingId = $(this).attr("id");
            var $list_selection = $("[data-content=list-selection][data-tab=" + listingId + "]");
            var $listing_options = $(
                "[data-content=pop-selection]",
                $list_selection
            );
            var selection_count = $(
                PF.obj.listing.selectors.list_item + ".selected",
                this
            ).length;
            $list_selection.attr('data-selected-count', selection_count);
            $listing_options.toggleClass("disabled", all_count === 0);
            $(".pop-box-menu li", $listing_options).each(function () {
                var is_select_all = $("[data-action=list-select-all]", this).exists();
                $(this).toggleClass(
                    "disabled",
                    is_select_all
                        ? selection_count === all_count
                        : selection_count === 0
                );
            });
            $("[data-text=selection-count]", $listing_options).text(
                selection_count > 0
                    ? selection_count
                    : ""
            );
            if ($content_listing.data("list") == "images") {
                var has_sfw = selection_count === 0 ||
                    $(
                        PF.obj.listing.selectors.list_item + ".selected[data-flag=safe]",
                        this
                    ).length > 0,
                    has_nsfw =
                        $(
                            PF.obj.listing.selectors.list_item +
                            ".selected[data-flag=unsafe]",
                            this
                        ).length > 0;
                $("[data-action=flag-safe]", $listing_options).parent()[
                    (has_nsfw ? "remove" : "add") + "Class"
                ]("hidden");
                $("[data-action=flag-unsafe]", $listing_options).parent()[
                    (has_sfw ? "remove" : "add") + "Class"
                ]("hidden");
            }
            if ($(this).is(":visible")) {
                $("body").toggleClass('--has-selection', selection_count > 0);
            }
        });
    },

    removeFromList: function ($target, msg) {
        if (typeof $target == "undefined") return;

        var $target = $target instanceof jQuery == false ? $($target) : $target,
            $content_listing = $(PF.obj.listing.selectors.content_listing_visible),
            target_size = $target.length;

        $target.fadeOut("fast"); // Promise

        // Update counts
        var type = $target.first().data("type"),
            new_count =
                parseInt($("[data-text=" + type + "-count]").text()) - target_size;

        CHV.fn.list_editor.updateUserCounters(
            $target.first().data("type"),
            target_size,
            "-"
        );

        $target.promise().done(function () {
            $(document).removeClass(
                CHV.fn.listingViewer.selectors.bodyShown.substr(1)
            );

            // Get count related to each list
            var affected_content_lists = {};
            $target.each(function () {
                $("[data-id=" + $(this).data("id") + "]").each(function () {
                    var list_id = $(this)
                        .closest(PF.obj.listing.selectors.content_listing)
                        .attr("id");

                    if (!affected_content_lists[list_id]) {
                        affected_content_lists[list_id] = 0;
                    }
                    affected_content_lists[list_id] += 1;
                });
            });

            if (target_size == 1) {
                $("[data-id=" + $(this).data("id") + "]").remove();
            } else {
                $target.each(function () {
                    $("[data-id=" + $(this).data("id") + "]").remove();
                });
            }

            PF.fn.listing.columnizerQueue();
            PF.fn.listing.refresh();

            CHV.fn.list_editor.selectionCount();

            if (typeof msg !== "undefined" && typeof msg == "string") {
                PF.fn.growl.call(msg);
            }
            if (!$(
                PF.obj.listing.selectors.content_listing_pagination,
                $content_listing
            ).exists() &&
                $(PF.obj.listing.selectors.list_item, $content_listing).length == 0
            ) {
                new_count = 0;
            }

            // On zero add the empty template
            if (new_count == 0) {
                $content_listing.html(PF.obj.listing.template.empty);
                // Reset ajaxed status of all
                $(
                    PF.obj.listing.selectors.content_listing +
                    ":not(" +
                    PF.obj.listing.selectors.content_listing_visible +
                    ")"
                ).data({
                    empty: null,
                    load: "ajax",
                });
                $("[data-content=list-selection], [data-content=list-slideshow], [data-content=list-settings]")
                    .filter("[data-tab=" + $content_listing.attr("id") + "]")
                    .addClass("disabled");
            } else {
                // Count isn't zero.. But the view?
                if (
                    $(PF.obj.listing.selectors.list_item, $content_listing).length == 0
                ) {
                    $(PF.obj.listing.selectors.pad_content).height(0);
                    if ($("[data-action=load-more]", $content_listing).exists()) {
                        $(PF.obj.listing.selectors.content_listing_visible).data("page", 0);
                        $("[data-action=load-more]", $content_listing).trigger("click");
                        PF.obj.listing.recolumnize = true;
                        return;
                    }
                    var $pagNext = $("[data-pagination=next]", $content_listing);
                    if ($pagNext.exists()) {
                        var hrefNext = $pagNext.attr("href");
                        var params = PF.fn.deparam(hrefNext);
                        if ("page" in params && params.page > 1) {
                            hrefNext = hrefNext.changeURLParameterValue(
                                "page",
                                params.page - 1
                            );
                        }
                        window.location = hrefNext;
                        return;
                    }
                }
            }
        });
    },

    deleteFromList: function ($target) {
        if (typeof growl == "undefined") {
            var growl = true;
        }
        var $target = $target instanceof jQuery == false ? $($target) : $target;
        this.removeFromList($target);
    },

    moveFromList: function ($target, growl) {
        if (typeof growl == "undefined") {
            var growl = true;
        }
        var $target = $target instanceof jQuery == false ? $($target) : $target;
        this.removeFromList($target);
    },

    toggleSelectItem: function ($list_item, select) {
        if (typeof select !== "boolean") {
            var select = !$list_item.hasClass('selected');
        }
        var $target = $(".viewer").is(":visible")
            ? $("[data-type=image][data-id=" + $list_item.attr("data-id") + "]")
            : $list_item;
        var $icon = $("[data-action=select] .btn-icon", $target);
        var add_class, remove_class, label_text;
        if ($target.hasClass('unselect')) {
            return;
        }
        $target.addClass("unselect");
        if (!select) {
            $target.removeClass("selected ui-selected");
            add_class = $icon.data("icon-unselected");
            remove_class = $icon.data("icon-selected");
            label_text = PF.fn._s("Select");
        } else {
            if(Boolean(window.navigator.vibrate)) {
                window.navigator.vibrate([15, 125, 25]);
            }
            $target.addClass("selected");
            add_class = $icon.data("icon-selected");
            remove_class = $icon.data("icon-unselected");
            label_text = PF.fn._s("Unselect");
        }
        $icon.removeClass(remove_class).addClass(add_class);
        $target.removeClass("unselect")
        $("[data-action=select] .label", $target).text(label_text);
        CHV.fn.list_editor.selectionCount();
    },
    selectItem: function ($list_item) {
        this.toggleSelectItem($list_item, true);
    },
    unselectItem: function ($list_item) {
        this.toggleSelectItem($list_item, false);
    },
    selectAll: function (e) {
        var $targets = $(PF.obj.listing.selectors.list_item + ":visible:not(.selected)");
        this.selectItem($targets);
        e.stopPropagation();
    },
    clearSelected: function () {
        var $targets = $(
            PF.obj.listing.selectors.list_item + ".selected",
            PF.obj.listing.selectors.content_listing_visible
        );
        this.unselectItem($targets);
    },

    updateItem: function ($target, response, action, growl) {
        var album_name;
        if ($target instanceof jQuery == false) {
            var $target = $($target);
        }
        var dealing_with = $target.data("type"),
            album = dealing_with == "image" ? response.album : response;
        if (!album) {
            album = {
                id_encoded: "",
                privacy: "public",
                url: response.user ? response.user.url : "",
            };
        }
        this.addAlbumtoModals(album);
        if (album.id_encoded) {
            $('option[value="' + album.id_encoded + '"]', "[name=form-album-id]").html(
                PF.fn.htmlEncode(album.name_with_privacy_readable_html)
            );
        }
        if (typeof action == "undefined") {
            var action = "edit";
        }
        if (action == "edit" || action == "move") {
            if (action == "move" && CHV.obj.resource.type == "album") {
                CHV.fn.list_editor.moveFromList($target, growl);
                return;
            }
            $target.attr("data-description", response.description);
            if (dealing_with == "image") {
                if (typeof response.title !== typeof undefined) {
                    $target.attr("data-title", response.title);
                    $target.find("[title]").attr("title", response.title);
                    $("[data-text=image-title]", $target).text(
                        PF.fn.htmlEncode(response.title)
                    );
                }
                if (typeof response.title_truncated !== typeof undefined) {
                    $("[data-text=image-title-truncated]", $target).html(
                        PF.fn.htmlEncode(response.title_truncated)
                    );
                }
                if (typeof response.category_id !== typeof undefined) {
                    $target.attr("data-category-id", response.category_id);
                }
                $target.attr({
                    "data-tags": response.tags_string,
                    "data-album-id": album.id_encoded,
                    "data-flag": response.nsfw == 1 ? "unsafe" : "safe",
                });
                $("[data-content=album-link]", $target).attr("href", album.url);
                if (album.name_truncated_html) {
                    album_name = album.name_truncated_html;
                }
            } else {
                album_name = PF.fn.htmlEncode(album.name);
                $target.attr({
                    "data-description": album.description,
                    "data-password": album.password,
                    "data-name": album_name,
                });
            }
            $target.attr("data-privacy", album.privacy);
            $("[data-text=album-name]", $target).html(album_name);
        }
    },

    addAlbumtoModals: function (album) {
        var added = false;
        $("[name=form-album-id]", "[data-modal]").each(function () {
            if (
                album.id_encoded &&
                !$('option[value="' + album.id_encoded + '"]', this).exists()
            ) {
                $(this).append(
                    '<option value="' +
                    album.id_encoded +
                    '">' +
                    album.name_with_privacy_readable_html +
                    "</option>"
                );
                added = true;
            }
        });
        if (added) {
            CHV.fn.list_editor.updateUserCounters("album", 1, "+");
        }
    },

    updateAlbum: function (album) {
        $("[data-id=" + album.id_encoded + "]").each(function () {
            if (album.html !== "") {
                $(this).after(album.html);
                $(this).remove();
            }
        });
    },

    updateUserCounters: function (counter, number, operation) {
        if (typeof operation == "undefined") {
            var operation = "+";
        }

        // Current resource counter
        var $count = $("[data-text=" + counter + "-count]"),
            $count_label = $("[data-text=" + counter + "-label]"),
            number = parseInt(number),
            old_count = parseInt($count.html()),
            new_count,
            delta;

        switch (operation) {
            case "+":
                new_count = old_count + number;
                break;
            case "-":
                new_count = old_count - number;
                break;
            case "=":
                new_count = number;
                break;
        }

        delta = new_count - old_count;

        // Total counter
        var $total_count = $("[data-text=total-" + $count.data("text") + "]"),
            $total_count_label = $(
                "[data-text=" + $total_count.data("text") + "-label]"
            ),
            old_total_count = parseInt($total_count.html()),
            new_total_count = old_total_count + delta;

        $count.text(new_count);
        $total_count.text(new_total_count);
        $count_label.text(
            $count_label.data(new_count == 1 ? "label-single" : "label-plural")
        );
        $total_count_label.text(
            $count_label.data(new_total_count == 1 ? "label-single" : "label-plural")
        );
    },

    updateMoveItemLists: function (response, dealing_with, $targets) {
        CHV.fn.list_editor.clearSelected();
        if (/image/.test(dealing_with)) {
            if (dealing_with == "image") {
                // single
                CHV.fn.list_editor.updateItem(
                    "[data-type=image][data-id=" + $targets.data("id") + "]",
                    response.image,
                    "move"
                );
            } else {
                $targets.each(function () {
                    CHV.fn.list_editor.updateItem(
                        "[data-type=image][data-id=" + $(this).data("id") + "]",
                        response,
                        "move",
                        false
                    );
                });
            }
        } else {
            CHV.fn.list_editor.moveFromList($targets, false);
            if (response.album) {
                if (
                    typeof response.albums_old !== "undefined" ?
                        response.request.album.new == "true" :
                        response.request.editing.new_album == "true"
                ) {
                    // Add option select to modals
                    CHV.fn.list_editor.addAlbumtoModals(response.album);

                    var old_count = parseInt($("[data-text=album-count]").text()) - 1;

                    $(PF.obj.listing.selectors.pad_content).each(function () {
                        var list_count = $(this).find(PF.obj.listing.selectors.list_item)
                            .length;

                        if (list_count == 0) {
                            return;
                        }

                        var params = PF.fn.parseQueryString(
                            $(this)
                                .closest(PF.obj.listing.selectors.content_listing)
                                .data("params")
                        );

                        if (params.sort == "date_desc" || old_count == list_count) {
                            $(this)[params.sort == "date_desc" ? "prepend" : "append"](
                                response.album.html
                            );
                        }
                    });
                } else {
                    CHV.fn.list_editor.updateAlbum(response.album);
                }
            }

            PF.fn.listing.columnizerQueue();
            PF.fn.listing.refresh(0);
        }
    },
};

CHV.fn.import = {
    errorHandler: function (response) {
        PF.fn.growl.call(response.error.message);
    },
    reset: function (id) {
        var id = parseInt(id);
        CHV.obj.import.working[id].stats = $.ajax({
            type: "POST",
            data: {
                action: "importReset",
                id: id,
            },
        });
        CHV.obj.import.working[id].stats.complete(function (XHR) {
            var response = XHR.responseJSON;
            if (response) {
                var $html = CHV.fn.import.parseTemplate(response.import);
                $(
                    "[data-id=" + response.import.id + "]",
                    CHV.obj.import.sel.root
                ).replaceWith($html);
                if (response.import.status != "working") {
                    clearInterval(CHV.obj.import.working[id].interval);
                }
            }
        });
    },
    updateStats: function (id) {
        var id = parseInt(id);
        if (
            "readyState" in CHV.obj.import.working[id].stats &&
            CHV.obj.import.working[id].stats.readyState != 4
        ) {
            console.error(
                "Aborting stats timeout call (previous call is still not ready)"
            );
            return;
        }
        CHV.obj.import.working[id].stats = $.ajax({
            type: "POST",
            data: {
                action: "importStats",
                id: id,
            },
        });
        CHV.obj.import.working[id].stats.complete(function (XHR) {
            var response = XHR.responseJSON;
            if (response) {
                var $html = CHV.fn.import.parseTemplate(response.import);
                $(
                    "[data-id=" + response.import.id + "]",
                    CHV.obj.import.sel.root
                ).replaceWith($html);
                if (response.import.status != "working") {
                    clearInterval(CHV.obj.import.working[id].interval);
                }
            }
        });
    },
    delete: {
        submit: function (id) {
            PF.obj.modal.form_data = {
                action: "importDelete",
                id: id,
            };
            return true;
        },
        deferred: {
            success: function (XHR) {
                var response = XHR.responseJSON;
                PF.fn.growl.call(PF.fn._s("Import ID %s removed", response.import.id));
                $(
                    "[data-id=" + response.import.id + "]",
                    CHV.obj.import.sel.root
                ).remove();
                if ($("li", CHV.obj.import.sel.root).size() == 1) {
                    $(CHV.obj.import.sel.root).addClass("hidden");
                }
            },
            error: function (XHR) {
                CHV.fn.import.errorHandler(XHR.responseJSON);
            },
        },
    },
    parseTemplate: function (dataset, $el) {
        var tpl = CHV.obj.import.rowTpl;
        for (var key in CHV.obj.import.importTr) {
            if (typeof dataset[key] != typeof undefined) {
                tpl = tpl.replaceAll("%" + key + "%", dataset[key]);
            }
        }
        tpl = tpl.replaceAll("%parse%", dataset.options.root);
        tpl = tpl.replaceAll("%shortParse%", dataset.options.root.charAt(0));
        tpl = tpl.replaceAll(
            "%displayStatus%",
            CHV.obj.import.statusesDisplay[dataset.status]
        );
        var $html = $($.parseHTML(tpl)).attr(
            "data-object",
            JSON.stringify(dataset)
        );
        return $html;
    },
};

CHV.fn.Palettes = {
    timeout: {},
    get: function () {
        return ($("html").get(0).className.match(/(^|\s)palette-\S+/g) || []).join(' ');
    },
    set: function (palette) {
        $("html")
            .attr("data-palette", palette)
            .removeClass(this.get())
            .addClass("palette-" + palette);
    },
    preview: function (palette) {
        $("html")
            .removeClass(this.get())
            .addClass("palette-" + palette);
    },
    save: function () {
        clearTimeout(this.timeout);
        this.timeout = setTimeout(function () {
            $.ajax({
                type: "POST",
                data: {
                    action: "paletteSet",
                    palette_id: CHV.obj.config.palettesId[$("html").attr("data-palette")],
                },
                cache: false,
            });
        }, 400);
    }
}

CHV.fn.settingsSearch = {
    selectors: {
        data: "#settings-search-data",
        form: "#dashboard-settings",
        trigger: "[data-action=settings-search]",
    },
    storageKey: "settingsSearchQuery",
    maxResults: 50,
    weights: {
        title: 4,
        section: 2,
        text: 1,
        options: 1,
    },
    data: null,
    docs: [],
    results: [],
    active: 0,
    query: "",
    root: null,
    input: null,
    list: null,
    clearButton: null,
    panel: null,
    lastFocus: null,
    closing: null,
    init: function () {
        let node = document.querySelector(this.selectors.data);
        if (!node) {
            return;
        }
        try {
            this.data = JSON.parse(node.textContent);
        } catch (e) {
            return;
        }
        this.docs = this.buildDocs();
        this.render();
        document.addEventListener("click", (e) => {
            if (e.target.closest(this.selectors.trigger)) {
                e.preventDefault();
                this.open();
            }
        });
        document.addEventListener("keydown", (e) => {
            let key = typeof e.key === "string" ? e.key : "";
            let isShortcut = (e.ctrlKey || e.metaKey) && !e.altKey && key.toLowerCase() === "k";
            if (this.isOpen()) {
                if (isShortcut) {
                    e.preventDefault();
                    this.input.focus();
                }
                return;
            }
            if (isShortcut) {
                e.preventDefault();
                this.open();
            }
        });
        window.addEventListener("hashchange", () => this.highlightTarget());
        this.highlightTarget();
    },
    buildDocs: function () {
        let docs = [];
        let sections = this.data.sections || {};
        Object.keys(sections).forEach((key) => {
            docs.push({
                section: key,
                id: "",
                title: sections[key].label,
                text: "",
                options: "",
                isSection: true,
            });
        });
        (this.data.fields || []).forEach(function (field) {
            if (!(field.s in sections)) {
                return;
            }
            docs.push({
                section: field.s,
                id: field.id,
                title: field.t,
                text: field.d,
                options: field.o || "",
                isSection: false,
            });
        });
        docs.forEach((doc, index) => {
            doc.index = index;
            doc.sectionLabel = doc.isSection ? "" : sections[doc.section].label;
            doc.folded = {
                title: this.fold(doc.title).str,
                section: this.fold(doc.sectionLabel).str,
                text: this.fold(doc.text).str,
                options: this.fold(doc.options).str,
            };
            doc.words = {
                title: this.words(doc.folded.title),
                section: this.words(doc.folded.section),
                text: this.words(doc.folded.text),
                options: this.words(doc.folded.options),
            };
        });

        return docs;
    },
    render: function () {
        let strings = this.data.strings;
        let root = document.createElement("div");
        root.id = "settings-search";
        root.className = "settings-search fullscreen black";
        root.hidden = true;
        root.setAttribute("role", "dialog");
        root.setAttribute("aria-modal", "true");
        root.setAttribute("aria-label", strings.placeholder);
        root.innerHTML = '<div class="settings-search-panel">'
            + '<div class="settings-search-bar">'
            + '<label class="settings-search-bar-icon fas fa-search" for="settings-search-input"></label>'
            + '<input id="settings-search-input" class="settings-search-input" type="text" autocomplete="off" autocorrect="off" autocapitalize="off" spellcheck="false" enterkeyhint="go" role="combobox" aria-autocomplete="list" aria-controls="settings-search-results" aria-expanded="true">'
            + '<button type="button" class="settings-search-clear fas fa-times" data-action="settings-search-clear"></button>'
            + "</div>"
            + '<div id="settings-search-results" class="settings-search-results" role="listbox"></div>'
            + '<div class="settings-search-footer">'
            + '<span><kbd>↑</kbd><kbd>↓</kbd> <span class="settings-search-footer-text"></span></span>'
            + '<span><kbd>↵</kbd> <span class="settings-search-footer-text"></span></span>'
            + '<span><kbd>esc</kbd> <span class="settings-search-footer-text"></span></span>'
            + "</div>"
            + "</div>";
        let footer = root.querySelectorAll(".settings-search-footer-text");
        footer[0].textContent = strings.navigate;
        footer[1].textContent = strings.select;
        footer[2].textContent = strings.close;
        let clear = root.querySelector("[data-action=settings-search-clear]");
        this.root = root;
        this.input = root.querySelector(".settings-search-input");
        this.input.placeholder = strings.placeholder;
        this.list = root.querySelector(".settings-search-results");
        this.clearButton = clear;
        this.panel = root.querySelector(".settings-search-panel");
        document.body.appendChild(root);
        this.input.addEventListener("input", () => this.search(this.input.value));
        this.input.addEventListener("keydown", (e) => this.onKeydown(e));
        root.addEventListener("keydown", (e) => {
            if (e.key === "Escape") {
                e.preventDefault();
                e.stopPropagation();
                this.close();
            } else if (e.key === "Tab") {
                e.preventDefault();
                this.input.focus();
            }
        });
        root.addEventListener("click", (e) => {
            if (e.target === root) {
                this.close();
                return;
            }
            if (e.target.closest("[data-action=settings-search-clear]")) {
                if (this.input.value === "") {
                    this.close();
                    return;
                }
                this.input.value = "";
                this.search("");
                this.input.focus();
                return;
            }
            let result = e.target.closest(".settings-search-result");
            if (result && !(e.ctrlKey || e.metaKey || e.shiftKey || e.button === 1)) {
                e.preventDefault();
                this.go(this.results[parseInt(result.dataset.index, 10)]);
            }
        });
        this.list.addEventListener("mousemove", (e) => {
            let result = e.target.closest(".settings-search-result");
            if (result) {
                this.setActive(parseInt(result.dataset.index, 10), false);
            }
        });
    },
    isOpen: function () {
        return this.root !== null && !this.root.hidden && this.closing === null;
    },
    open: function () {
        if (!this.root || this.isOpen()) {
            return;
        }
        if (this.closing !== null) {
            clearTimeout(this.closing);
            this.closing = null;
        }
        this.lastFocus = document.activeElement;
        let stored = "";
        try {
            stored = sessionStorage.getItem(this.storageKey) || "";
        } catch (e) {}
        this.root.hidden = false;
        document.documentElement.classList.add("settings-search-open");
        PF.fn.modal.animateIn(this.root, this.panel);
        this.input.value = stored;
        this.search(stored);
        this.input.focus();
        this.input.select();
    },
    close: function () {
        if (!this.isOpen()) {
            return;
        }
        this.closing = PF.fn.modal.animateOut(this.root, this.panel, () => {
            this.closing = null;
            this.root.hidden = true;
            document.documentElement.classList.remove("settings-search-open");
        });
        if (this.lastFocus && document.contains(this.lastFocus)) {
            this.lastFocus.focus({ preventScroll: true });
        }
    },
    onKeydown: function (e) {
        switch (e.key) {
            case "ArrowDown":
            case "ArrowUp":
                e.preventDefault();
                if (this.results.length > 0) {
                    let step = e.key === "ArrowDown" ? 1 : -1;
                    this.setActive((this.active + step + this.results.length) % this.results.length, true);
                }
                break;
            case "Enter":
                if (e.isComposing) {
                    return;
                }
                e.preventDefault();
                e.stopPropagation();
                if (this.results[this.active]) {
                    this.go(this.results[this.active], e.ctrlKey || e.metaKey);
                }
                break;
        }
    },
    go: function (doc, newTab) {
        let url = this.url(doc);
        if (newTab) {
            window.open(url, "_blank");
            return;
        }
        this.close();
        let target = new URL(url, window.location.href);
        if (target.pathname === window.location.pathname && target.search === window.location.search) {
            if (target.hash === window.location.hash) {
                this.highlightTarget();
            } else {
                window.location.hash = target.hash;
            }
            return;
        }
        window.location.href = url;
    },
    url: function (doc) {
        let url = this.data.sections[doc.section].url;

        return doc.id === "" ? url : url + "#" + encodeURIComponent(doc.id);
    },
    search: function (query) {
        this.query = query;
        try {
            sessionStorage.setItem(this.storageKey, query);
        } catch (e) {}
        let clearLabel = query === "" ? this.data.strings.close : this.data.strings.clear;
        this.clearButton.title = clearLabel;
        this.clearButton.setAttribute("aria-label", clearLabel);
        let terms = this.words(this.fold(query).str);
        let results;
        if (terms.length === 0) {
            results = this.docs.filter(function (doc) {
                return doc.isSection;
            });
        } else {
            let phrase = terms.join(" ");
            results = [];
            this.docs.forEach((doc) => {
                let score = 0;
                for (let i = 0; i < terms.length; i++) {
                    let termScore = this.scoreTerm(doc, terms[i]);
                    if (termScore === 0) {
                        return;
                    }
                    score += termScore;
                }
                if (doc.folded.title.indexOf(phrase) === 0) {
                    score += this.weights.title;
                }
                if (doc.isSection) {
                    score += 1;
                }
                results.push({ doc: doc, score: score });
            });
            results.sort(function (a, b) {
                return b.score - a.score || a.doc.index - b.doc.index;
            });
            results = results.slice(0, this.maxResults).map(function (result) {
                return result.doc;
            });
        }
        this.results = results;
        this.renderResults(terms);
    },
    scoreTerm: function (doc, term) {
        let best = 0;
        let fuzzy = term.length >= 4 ? Math.min(2, Math.floor(term.length * 0.2)) : 0;
        Object.keys(this.weights).forEach((field) => {
            let words = doc.words[field];
            let match = 0;
            for (let i = 0; i < words.length && match < 1; i++) {
                let word = words[i];
                if (word === term) {
                    match = 1;
                } else if (word.indexOf(term) === 0) {
                    match = Math.max(match, 0.8);
                } else if (fuzzy > 0 && Math.abs(word.length - term.length) <= fuzzy
                    && this.distance(word, term, fuzzy) <= fuzzy) {
                    match = Math.max(match, 0.2);
                }
            }
            if (match === 0 && doc.folded[field].indexOf(term) !== -1) {
                match = 0.5;
            }
            best = Math.max(best, match * this.weights[field]);
        });

        return best;
    },
    distance: function (a, b, max) {
        let previous = [];
        for (let j = 0; j <= b.length; j++) {
            previous[j] = j;
        }
        for (let i = 1; i <= a.length; i++) {
            let current = [i];
            let rowMin = i;
            for (let j = 1; j <= b.length; j++) {
                let cost = a[i - 1] === b[j - 1] ? 0 : 1;
                current[j] = Math.min(previous[j] + 1, current[j - 1] + 1, previous[j - 1] + cost);
                rowMin = Math.min(rowMin, current[j]);
            }
            if (rowMin > max) {
                return max + 1;
            }
            previous = current;
        }

        return previous[b.length];
    },
    renderResults: function (terms) {
        let html = "";
        if (this.results.length === 0) {
            let message = this.escape(this.data.strings.noResults).replace(
                "%s",
                "<b>" + this.escape(this.query.trim()) + "</b>"
            );
            html = '<div class="settings-search-empty">' + message + "</div>";
        } else if (terms.length === 0) {
            html += '<div class="settings-search-heading">' + this.escape(this.data.strings.sections) + "</div>";
        }
        this.results.forEach((doc, index) => {
            let section = this.data.sections[doc.section];
            let badge = section.edition ? (this.data.badges[section.edition] || "") : "";
            let text = doc.text === "" ? "" : this.excerpt(doc.text, terms);
            let options = doc.options !== "" && this.ranges(doc.options, terms).length > 0
                ? this.excerpt(doc.options, terms)
                : "";
            html += '<a class="settings-search-result" id="settings-search-result-' + index + '"'
                + ' href="' + this.escape(this.url(doc)) + '" data-index="' + index + '" role="option" tabindex="-1">'
                + '<span class="settings-search-result-icon ' + this.escape(section.icon) + '"></span>'
                + '<span class="settings-search-result-body">'
                + '<span class="settings-search-result-title">'
                + (doc.isSection ? "" : '<span class="settings-search-result-section">'
                    + this.highlight(doc.sectionLabel, terms)
                    + '</span><span class="settings-search-result-separator fas fa-angle-right"></span>')
                + "<span>" + this.highlight(doc.title, terms) + "</span>"
                + badge
                + "</span>"
                + (text === "" ? "" : '<span class="settings-search-result-text">' + text + "</span>")
                + (options === "" ? "" : '<span class="settings-search-result-options"><span class="fas fa-list-ul"></span> ' + options + "</span>")
                + "</span>"
                + '<span class="settings-search-result-enter fas fa-arrow-turn-down"></span>'
                + "</a>";
        });
        this.list.innerHTML = html;
        this.list.scrollTop = 0;
        this.setActive(0, false);
    },
    setActive: function (index, scroll) {
        this.active = index;
        let activeNode = null;
        this.list.querySelectorAll(".settings-search-result").forEach(function (node) {
            let isActive = parseInt(node.dataset.index, 10) === index;
            node.classList.toggle("--active", isActive);
            node.setAttribute("aria-selected", isActive ? "true" : "false");
            if (isActive) {
                activeNode = node;
            }
        });
        if (activeNode) {
            this.input.setAttribute("aria-activedescendant", activeNode.id);
            if (scroll) {
                activeNode.scrollIntoView({ block: "nearest" });
            }
        } else {
            this.input.removeAttribute("aria-activedescendant");
        }
    },
    excerpt: function (text, terms) {
        let ranges = this.ranges(text, terms);
        let start = 0;
        if (ranges.length > 0 && ranges[0][0] > 60) {
            start = text.lastIndexOf(" ", ranges[0][0] - 40);
            start = start === -1 ? ranges[0][0] - 40 : start + 1;
        }
        if (start === 0) {
            return this.highlight(text, terms);
        }

        return "…" + this.highlight(text.slice(start), terms);
    },
    highlight: function (text, terms) {
        let ranges = this.ranges(text, terms);
        let html = "";
        let cursor = 0;
        ranges.forEach((range) => {
            html += this.escape(text.slice(cursor, range[0]))
                + "<mark>" + this.escape(text.slice(range[0], range[1])) + "</mark>";
            cursor = range[1];
        });

        return html + this.escape(text.slice(cursor));
    },
    ranges: function (text, terms) {
        if (terms.length === 0 || text === "") {
            return [];
        }
        let folded = this.fold(text);
        let ranges = [];
        terms.forEach(function (term) {
            let from = 0;
            let at;
            while ((at = folded.str.indexOf(term, from)) !== -1) {
                ranges.push([folded.starts[at], folded.ends[at + term.length - 1]]);
                from = at + term.length;
            }
        });
        ranges.sort(function (a, b) {
            return a[0] - b[0] || b[1] - a[1];
        });
        let merged = [];
        ranges.forEach(function (range) {
            let last = merged[merged.length - 1];
            if (last && range[0] <= last[1]) {
                last[1] = Math.max(last[1], range[1]);
            } else {
                merged.push(range.slice());
            }
        });

        return merged;
    },
    /**
     * Case and diacritic insensitive form of `text`, mapping each folded
     * char to the start and end of the original char it comes from.
     */
    fold: function (text) {
        let str = "";
        let starts = [];
        let ends = [];
        let index = 0;
        for (let char of text) {
            let folded = char.normalize("NFD").replace(/[\u0300-\u036f]/g, "").toLowerCase();
            for (let i = 0; i < folded.length; i++) {
                starts.push(index);
                ends.push(index + char.length);
            }
            str += folded;
            index += char.length;
        }

        return { str: str, starts: starts, ends: ends };
    },
    words: function (folded) {
        return folded.split(/[^\p{L}\p{N}\p{M}]+/u).filter(function (word) {
            return word !== "";
        });
    },
    escape: function (text) {
        return String(text)
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#39;");
    },
    highlightTarget: function () {
        let form = document.querySelector(this.selectors.form);
        let id = "";
        try {
            id = decodeURIComponent(window.location.hash.slice(1));
        } catch (e) {
            return;
        }
        if (!form || id === "") {
            return;
        }
        let field = document.getElementById(id);
        if (!field || !form.contains(field)) {
            return;
        }
        let target = field.closest(".input-label") || field;
        while (target && target !== form && target.getClientRects().length === 0) {
            target = target.parentElement;
        }
        if (!target || target === form) {
            return;
        }
        target.scrollIntoView({ block: "center", behavior: "smooth" });
        target.classList.remove("settings-search-target");
        void target.offsetWidth;
        target.classList.add("settings-search-target");
        setTimeout(function () {
            target.classList.remove("settings-search-target");
        }, 2500);
        if (field.getClientRects().length > 0
            && $(field).is(":input:not([type=hidden]):not(:disabled):not([readonly])")
            && window.matchMedia("(pointer: fine)").matches) {
            field.focus({ preventScroll: true });
        }
    },
};

CHV.fn.license = {
    set: {
        submit: function () {
            var $modal = $(PF.obj.modal.selectors.root),
                submit = true;
            $.each($(":input", $modal), function (i, v) {
                if ($(this).val() == "" && $(this).attr("required")) {
                    $(this).highlight();
                    submit = false;
                }
            });
            if (!submit) {
                return false;
            }
            PF.obj.modal.form_data = {
                action: "set-license-key",
                key: $("[name=chevereto-license-key]", $modal).val(),
            };
            return true;
        },
        complete: {
            success: function (XHR) {
                let response = XHR.responseJSON;
                let $trigger = $("[data-action=upgrade]");
                if(CHV.obj.system_info.edition === 'free') {
                    $trigger.removeClass("hidden");
                    $trigger.trigger("click");
                    return;
                }
                PF.fn.growl.call(PF.fn._s(response.success.message));
            },
            error: function (XHR) {
                var response = XHR.responseJSON;
                PF.fn.growl.call(PF.fn._s(response.error.message));
            },
        },
    },
};

CHV.fn.user_background = {
    delete: {
        submit: function () {
            PF.obj.modal.form_data = {
                action: "delete",
                delete: "background",
                owner: CHV.obj.resource.user.id,
            };
            return true;
        },
        deferred: {
            success: {
                before: function (XHR) {
                    $("[data-content=user-background-cover-src]").css(
                        "background-image",
                        "none"
                    );
                    $("[data-content=user-background-cover], .top-user")
                        .addClass("no-background");
                    $("[data-content=user-background-cover]").height("");
                    $("[data-content=user-upload-background]")
                        .removeClass("hidden")
                        .show();
                    $("[data-content=user-change-background]").hide();
                },
                done: function (XHR) {
                    PF.fn.modal.close();
                },
            },
            error: function (XHR) {
                PF.fn.growl.call(
                    PF.fn._s("Error deleting profile background image.")
                );
            },
        },
    },
};

CHV.fn.user_api = {
    delete: {
        submit: function () {
            PF.obj.modal.form_data = {
                action: "delete",
                delete: "api_key",
                owner: CHV.obj.resource.user.id,
            };
            return true;
        },
        deferred: {
            success: {
                before: function (XHR) {
                },
                done: function (XHR) {
                    PF.fn.modal.close(function () {
                        location.reload();
                    });
                },
            },
            error: function (XHR) {
                PF.fn.growl.call(
                    XHR.responseJSON.error.message
                );
            },
        },
    },
};

CHV.fn.user_two_factor = {
    delete: {
        submit: function () {
            PF.obj.modal.form_data = {
                action: "delete",
                delete: "two_factor",
                owner: CHV.obj.resource.user.id,
            };
            return true;
        },
        deferred: {
            success: {
                before: function (XHR) {
                },
                done: function (XHR) {
                    PF.fn.modal.close(function () {
                        location.reload();
                    });
                },
            },
            error: function (XHR) {
                PF.fn.growl.call(
                    XHR.responseJSON.error.message
                );
            },
        },
    },
};

CHV.str.mainform = "[data-content=main-form]";
CHV.obj.timezone = {
    selector: "[data-content=timezone]",
    input: "#timezone-region",
};


$(function () {
    var resizedFinished;
    $(window).resize(function (e) {
        clearTimeout(resizedFinished);
        resizedFinished = setTimeout(function () {
            CHV.fn.uploader.boxSizer();
            CHV.fn.bindSelectableItems();
            CHV.fn.listingViewer.placeholderSizing();
            prevWidth = $(window).width();
            prevHeight = $(window).height();
        }, 10);
    });
    if (window.opener) {
        var ensureOpenerUploadPlugin = function () {
            if (!window.name) {
                return;
            }
            CHV.obj.opener.uploadPlugin[window.name] = {
                autoInsert: false,
                autoClose: true,
                ...CHV.obj.opener.uploadPlugin[window.name],
            };
        };
        var requestOpenerSettings = function () {
            ensureOpenerUploadPlugin();
            window.opener.postMessage({
                id: window.name,
                requestAction: "postSettings",
            },
                "*"
            );
        };
        ensureOpenerUploadPlugin();
        $(window).on("load", function () {
            requestOpenerSettings();
        });
        $(window).on("pageshow", function () {
            requestOpenerSettings();
        });
        $(window).on("message", function (e) {
            var data = e.originalEvent.data;
            var type = typeof data.type === typeof undefined
                ? "upload-plugin"
                : data.type;
            if(type === "upload-plugin") {
                if (typeof data.id == typeof undefined ||
                    typeof data.settings == typeof undefined
                ) {
                    return;
                }
                if (window.name !== data.id) {
                    return;
                }
                if("autoInsert" in data.settings) {
                    if(! data.settings.autoInsert || data.settings.autoInsert == '0') {
                        data.settings.autoInsert = false;
                    }
                }
                if("autoClose" in data.settings) {
                    data.settings.autoClose = data.settings.autoClose && data.settings.autoClose != '0';
                }
                CHV.obj.opener.uploadPlugin[data.id] = {...CHV.obj.opener.uploadPlugin[data.id], ...data.settings};
            }
        });
        if (document.readyState === "complete") {
            requestOpenerSettings();
        }
    }
    if ($("#home-cover, #maintenance-wrapper, #login").exists()) {
        var landing_src = $("#maintenance-wrapper").exists() ?
            $("#maintenance-wrapper")
                .css("background-image")
                .slice(4, -1)
                .replace(/^\"|\"$/g, "") :
            $(".home-cover-img", "#home-cover-slideshow").first().attr("data-src");

        function showHomeCover() {
            $("body").addClass("load");
            if (!$("#maintenance-wrapper").exists()) {
                $(".home-cover-img", "#home-cover-slideshow")
                    .first()
                    .css("background-image", "url(" + landing_src + ")")
                    .addClass("animate-in--alt")
                    .removeAttr("data-src");
            }
            setTimeout(function () {
                setTimeout(function () {
                    $("body").addClass("loaded");
                }, 400 * 3);

                setTimeout(function () {
                    showHomeSlideshow();
                }, 7000);
            }, 400 * 1.5);
        }

        var showHomeSlideshowInterval = function () {
            setTimeout(function () {
                showHomeSlideshow();
            }, 8000);
        };

        function showHomeSlideshow() {
            var $image = $(
                ".home-cover-img[data-src]",
                "#home-cover-slideshow"
            ).first();
            var $images = $(".home-cover-img", "#home-cover-slideshow");
            if ($image.length == 0) {
                if ($images.length == 1) return;
                $images.first().removeClass("animate-in");
                $("#home-cover-slideshow").append($images.first());
                setTimeout(function () {
                    $(".home-cover-img:last", "#home-cover-slideshow").addClass(
                        "animate-in"
                    );
                }, 20);
                setTimeout(function () {
                    $(".home-cover-img:not(:last)", "#home-cover-slideshow").removeClass(
                        "animate-in"
                    );
                }, 4000);
                showHomeSlideshowInterval();
            } else {
                var src = $image.attr("data-src");
                $("<img/>")
                    .attr("src", src)
                    .on("load error", function () {
                        $(this).remove();
                        $image
                            .css("background-image", "url(" + src + ")")
                            .addClass("animate-in")
                            .removeAttr("data-src");
                        setTimeout(function () {
                            $(
                                ".home-cover-img:not(:last)",
                                "#home-cover-slideshow"
                            ).removeClass("animate-end animate-in--alt");
                        }, 2000);
                        showHomeSlideshowInterval();
                    });
            }
        }

        if (landing_src) {
            $("<img/>")
                .attr("src", landing_src)
                .on("load error", function () {
                    $(this).remove();
                    showHomeCover();
                });
        } else {
            showHomeCover();
        }
    }

    var anywhere_upload = CHV.fn.uploader.selectors.root;
    var anywhere_upload_queue = CHV.fn.uploader.selectors.queue;
    var $anywhere_upload = $(anywhere_upload);
    var $anywhere_upload_queue = $(anywhere_upload_queue);

    $(document).on("click", "[data-action=top-bar-upload]", function (e) {
        if (!$("body").is("#upload") && $(this).data("link") === 'js') {
            CHV.fn.uploader.toggle({ reset: false });
        }
        if ($(this).data("link") !== 'page') {
            e.preventDefault();
            e.stopPropagation();
        }
    });

    var timeoutPalette;
    $(document).on("click mouseover mouseout", "[data-action=palette]", function (e) {
        clearTimeout(timeoutPalette);
        e.preventDefault();
        var palette = $(this).data("palette");
        switch (e.type) {
            case "mouseover":
                timeoutPalette = setTimeout(function () {
                    CHV.fn.Palettes.preview(palette);
                }, 1000);
                break;
            case "mouseout":
                palette = $("html").attr("data-palette") || '';
                CHV.fn.Palettes.set(palette);
                break;
            case "click":
                e.stopPropagation();
                $("[data-action=palette]", "[data-content=palettes]").removeClass("current");
                $(this).addClass("current");
                CHV.fn.Palettes.set(palette);
                CHV.fn.Palettes.save();
                const event = new Event("paletteChanged");
                document.dispatchEvent(event);
                break;
        }
    });
    $(document).on("change", "#palettes", function (e) {
        CHV.fn.Palettes.set(this.value);
        CHV.fn.Palettes.save();
    });

    $("[data-action=close-upload]", $anywhere_upload).click(function () {
        if ($anywhere_upload.is(":animated")) {
            return;
        }
        $("[data-action=top-bar-upload]", "#top-bar").trigger("click");
    });

    $("[data-action=reset-upload]", $anywhere_upload).click(function () {
        if (CHV.fn.uploader.isUploading) {
            $(
                "[data-action=cancel-upload-remaining], [data-action=cancel-upload]",
                $anywhere_upload
            ).trigger("click");
        }
        CHV.fn.uploader.reset();
    });

    $(
        "[data-action=cancel-upload-remaining], [data-action=cancel-upload]",
        $anywhere_upload
    ).click(function () {
        CHV.fn.uploader.isUploading = false;
        $("[data-action=cancel]", $anywhere_upload_queue).click();
        if (Object.size(CHV.fn.uploader.results.success) > 0) {
            CHV.fn.uploader.displayResults();
            return;
        } else {
            CHV.fn.uploader.reset();
        }
    });

    $(document).on(
        "click",
        "[data-action=upload-privacy]:not(disabled)",
        function (e) {
            if (e.isDefaultPrevented()) return;
            current_privacy = $(this).data("privacy");
            target_privacy = current_privacy == "public" ? "private" : "public";
            this_lock = $(".icon", this).data("lock");
            this_unlock = $(".icon", this).data("unlock");
            $(".icon", this)
                .removeClass(this_lock + " " + this_unlock)
                .addClass(current_privacy == "public" ? this_lock : this_unlock);
            $(this).data("privacy", target_privacy);

            $("[data-action=upload-privacy-copy]").html(
                $("[data-action=upload-privacy]").html()
            );

            $upload_button = $("[data-action=upload]", $anywhere_upload);
            $upload_button.text($upload_button.data(target_privacy));

            $(this).tipTip("hide");
        }
    );

    $(CHV.fn.uploader.selectors.file + ", " + CHV.fn.uploader.selectors.camera)
        .on("change", function (e) {
            if (!$(CHV.fn.uploader.selectors.root).data("shown")) {
                CHV.fn.uploader.toggle({
                    callback: function (e) {
                        CHV.fn.uploader.add(e);
                    },
                },
                    e
                );
            } else {
                CHV.fn.uploader.add(e);
            }
        })
        .on("click", function (e) {
            if ($(this).data("login-needed") && !PF.fn.is_user_logged()) {
                return;
            }
        });

    function isFileTransfer(e) {
        var e = e.originalEvent,
            isFileTransfer = false;
        if (e.dataTransfer.types) {
            for (var i = 0; i < e.dataTransfer.types.length; i++) {
                if (e.dataTransfer.types[i] == "Files") {
                    isFileTransfer = true;
                    break;
                }
            }
        }
        return isFileTransfer;
    }

    if ($(CHV.fn.uploader.selectors.root).exists()) {
        $("body").on({
            dragenter: function (e) {
                e.preventDefault();
                if (!isFileTransfer(e)) {
                    return false;
                }
                if (!$(CHV.fn.uploader.selectors.dropzone).exists()) {
                    $("body").append(
                        $(
                            '<div id="' +
                            CHV.fn.uploader.selectors.dropzone.replace("#", "") +
                            '"/>'
                        ).css({
                            width: "100%",
                            height: "100%",
                            position: "fixed",
                            /* opacity: 0.5, background: "red",*/
                            zIndex: 1000,
                            left: 0,
                            top: 0,
                        })
                    );
                }
            },
        });
        $(document).on({
            dragover: function (e) {
                e.preventDefault();
                if (!isFileTransfer(e)) {
                    return false;
                }
                if (!$(CHV.fn.uploader.selectors.root).data("shown")) {
                    CHV.fn.uploader.toggle({
                        reset: false,
                    });
                }
            },
            dragleave: function (e) {
                $(CHV.fn.uploader.selectors.dropzone).remove();
                if ($.isEmptyObject(CHV.fn.uploader.files)) {
                    CHV.fn.uploader.toggle();
                }
            },
            drop: function (e) {
                e.preventDefault();
                CHV.fn.uploader.add(e);
                $(CHV.fn.uploader.selectors.dropzone).remove();
            },
        },
            CHV.fn.uploader.selectors.dropzone
        );
    }
    $(document).on("keyup change", "[data-action=resize-combo-input]", function (
        e
    ) {
        var $parent = $(this).closest("[data-action=resize-combo-input]");
        var $input_width = $("[name=form-width]", $parent);
        var $input_height = $("[name=form-height]", $parent);
        var ratio = $input_width.data("initial") / $input_height.data("initial");
        var image = {
            width: Math.round($input_width.prop("value") / ratio),
            height: Math.round($input_height.prop("value") * ratio),
        };
        if ($(e.target).is($input_width)) {
            $input_height.prop("value", Math.round(image.width));
        } else {
            $input_width.prop("value", Math.round(image.height));
        }
    });

    $(document).on(
        "click",
        anywhere_upload_queue + " [data-action=edit]",
        function () {
            var $item = $(this).closest("li");
            var id = $item.data("id");
            var file = CHV.fn.uploader.files[id];
            var media = file.type.substring(0, file.type.indexOf("/"));
            var modal = PF.obj.modal.selectors.root;
            var queueObject = $.extend({}, file.formValues || file.parsedMeta);
            var injectKeys = ["album_id", "category_id", "nsfw"];
            for (var i = 0; i < injectKeys.length; i++) {
                var key = injectKeys[i];
                if (typeof queueObject[key] == typeof undefined) {
                    var $object = $(
                        "[name=upload-" + key.replace("_", "-") + "]",
                        CHV.fn.uploader.selectors.root
                    );
                    var value = $object.prop(
                        $object.is(":checkbox") ? "checked" : "value"
                    );
                    queueObject[key] = $object.is(":checkbox") ?
                        value ?
                            "1" :
                            null :
                        value;
                }
            }
            PF.fn.modal.call({
                type: "html",
                template: $("#anywhere-upload-edit-item").html(),
                callback: function () {
                    $("[data-content=icon]", modal).addClass('fa-file-' + media);
                    var imageMaxCfg = {
                        width: CHV.obj.config.image.max_width != 0 ?
                            CHV.obj.config.image.max_width : queueObject.width,
                        height: CHV.obj.config.image.max_height != 0 ?
                            CHV.obj.config.image.max_height : queueObject.height,
                    };

                    var imageMax = $.extend({}, imageMaxCfg);
                    var ratio = queueObject.width / queueObject.height;

                    imageMax.width = Math.round(imageMaxCfg.height * ratio);
                    imageMax.height = Math.round(imageMaxCfg.width / ratio);

                    if (imageMax.height > imageMaxCfg.height) {
                        imageMax.height = imageMaxCfg.height;
                        imageMax.width = Math.round(imageMax.height * ratio);
                    }

                    if (imageMax.width > imageMaxCfg.width) {
                        imageMax.width = imageMaxCfg.width;
                        imageMax.height = Math.round(imageMax.width / ratio);
                    }

                    $.each(queueObject, function (i, v) {
                        var name = "[name=form-" + i.replace(/_/g, "-") + "]";
                        var $input = $(name, modal);

                        if (!$input.exists()) {
                            return true;
                        }

                        if ($input.is(":checkbox")) {
                            $input.prop("checked", $input.attr("value") == v);
                        } else if ($input.is("select")) {
                            var $option = $input.find('[value="' + v + '"]');
                            if (!$option.exists()) {
                                $option = $input.find("option:first");
                            }
                            $option.prop("selected", true);
                        } else {
                            $input.prop("value", v);
                        }

                        if (i == "width" || i == "height") {
                            var max = imageMax[i];
                            var value = file.parsedMeta[i] > max ? max : file.parsedMeta[i];
                            $input
                                .prop("max", value)
                                .data("initial", file.parsedMeta[i])
                                .prop("value", value);
                            if(media !== "image") {
                                $input
                                    .prop("disabled", true)
                                    .closest("[data-action=resize-combo-input]").hide();
                            }
                        }
                    });

                    if (file.parsedMeta.mimetype !== "image/gif") {
                        $("[ data-content=animated-gif-warning]", modal).remove();
                    }

                    var source_canvas = $(".queue-item[data-id=" + id + "] .preview .canvas")[0];
                    if (!source_canvas) {
                        return; // no-preview item: empty .image-preview stays hidden
                    }
                    $(".image-preview", modal).append(
                        $("<canvas/>", {
                            class: "canvas checkered-background",
                        })
                    );
                    var target_canvas = $(".image-preview .canvas", modal)[0];
                    target_canvas.width = source_canvas.width;
                    target_canvas.height = source_canvas.height;
                    var target_canvas_ctx = target_canvas.getContext("2d");
                    target_canvas_ctx.drawImage(source_canvas, 0, 0);
                },
                confirm: function () {
                    if (!PF.fn.form_modal_has_changed()) {
                        PF.fn.modal.close();
                        return;
                    }

                    // Validations (just in case)
                    var errors = false;
                    $.each(["width", "height"], function (i, v) {
                        var $input = $("[name=form-" + v + "]", modal);
                        var input_val = parseInt($input.val());
                        var min_val = parseInt($input.attr("min"));
                        var max_val = parseInt($input.attr("max"));
                        if (input_val > max_val || input_val < min_val) {
                            $input.highlight();
                            errors = true;
                            return true;
                        }
                    });

                    if (errors) {
                        return false;
                    }

                    if (typeof file.formValues == typeof undefined) {
                        file.formValues = {
                            title: null,
                            tags: null,
                            category_id: null,
                            width: null,
                            height: null,
                            nsfw: null,
                            expiration: null,
                            description: null,
                            album_id: null,
                        };
                    }

                    $(":input[name]", modal).each(function (i, v) {
                        var key = $(this)
                            .attr("name")
                            .replace("form-", "")
                            .replace(/-/g, "_");
                        if (typeof file.formValues[key] == typeof undefined) return true;
                        file.formValues[key] = $(this).is(":checkbox") ?
                            $(this).is(":checked") ?
                                $(this).prop("value") :
                                null :
                            $(this).prop("value");
                    });

                    CHV.fn.uploader.files[id].formValues = file.formValues;

                    return true;
                },
            });
        }
    );

    $(document).on(
        "click",
        anywhere_upload_queue + " [data-action=cancel]",
        function () {
            var $item = $(this).closest("li"),
                $queue = $item.closest("ul"),
                id = $item.data("id"),
                queue_height = $queue.height(),
                item_xhr_cancel = false;

            if ($item.hasClass("completed") || $item.hasClass("failed")) {
                return;
            }

            $("#tiptip_holder").hide();

            $item.tipTip("destroy").remove();

            if (queue_height !== $queue.height()) {
                CHV.fn.uploader.boxSizer();
            }
            if (!$("li", $anywhere_upload_queue).exists()) {
                $(
                    "[data-group=upload-queue-ready], [data-group=upload-queue], [data-group=upload-queue-ready]",
                    $anywhere_upload
                ).css("display", "");
            }

            if (CHV.fn.uploader.files[id]) {
                if(typeof CHV.fn.uploader.files[id].xhr !== "undefined") {
                    CHV.fn.uploader.files[id].xhr.abort();
                    item_xhr_cancel = true;
                }
                if (typeof CHV.fn.uploader.files[id].chunksXHRs !== "undefined") {
                    CHV.fn.uploader.files[id].chunksXHRs.forEach(xhr => {
                        if (xhr && xhr.readyState !== 4) {
                            xhr.abort();
                            if (xhr.upload) {
                                xhr.upload.onprogress = null;
                            }
                        }
                    });
                    item_xhr_cancel = true;
                }
            }

            if (
                typeof CHV.fn.uploader.files[id] !== typeof undefined &&
                typeof CHV.fn.uploader.files[id].fromClipboard !== typeof undefined
            ) {
                var c_checksum = CHV.fn.uploader.files[id].checksum;
                var c_index = CHV.fn.uploader.clipboardImages.indexOf(c_checksum);
                if (c_index > -1) {
                    CHV.fn.uploader.clipboardImages.splice(c_index, 1);
                }
            }

            delete CHV.fn.uploader.files[id];

            CHV.fn.uploader.queueSize();

            if (Object.size(CHV.fn.uploader.files) == 0) {
                if (!("success" in CHV.fn.uploader) ||
                    !("results" in CHV.fn.uploader) ||
                    (Object.size(CHV.fn.uploader.results.success) == 0 &&
                        Object.size(CHV.fn.uploader.results.error) == 0)
                ) {
                    CHV.fn.uploader.reset();
                }
            } else {
                if (item_xhr_cancel && $("li.waiting", $queue).first().length !== 0) {
                    CHV.fn.uploader.upload($("li.waiting", $queue).first());
                }
            }
        }
    );

    $(document).on("click", "[data-action=upload]", function () {
        if (typeof CHV.obj.logged_user === "undefined" && $('#upload-tos').prop('checked') === false) {
            $('#upload-tos').prop("required", true)[0].reportValidity();
            return false;
        }
        $(
            "[data-group=upload], [data-group=upload-queue-ready]",
            $anywhere_upload
        ).hide();
        $anywhere_upload
            .removeClass("queueReady")
            .addClass("queueUploading")
            .find("[data-group=uploading]")
            .show();
        CHV.fn.uploader.queueSize();
        CHV.fn.uploader.canAdd = false;
        $queue_items = $("li", $anywhere_upload_queue);
        $queue_items.addClass("uploading waiting");
        CHV.fn.uploader.timestamp = new Date().getTime();
        CHV.fn.uploader.upload($queue_items.first("li"));
    });

    if ($("#top-bar-shade").exists() && $("#top-bar-shade").css("opacity")) {
        $("#top-bar-shade").data(
            "initial-opacity",
            Number($("#top-bar-shade").css("opacity"))
        );
    }

    CHV.fn.bindSelectableItems();

    if ($("body#image").exists()) {
        if ($(CHV.obj.image_viewer.selector + " [data-load=full]").length > 0) {
            $(document).on("click", CHV.obj.image_viewer.loader, function (e) {
                CHV.fn.viewerLoadImage();
            });
            var show_loader = $(CHV.obj.image_viewer.loader).data("size") > CHV.obj.config.image.load_max_filesize.getBytes();
            // if($(CHV.obj.image_viewer.loader).data("media") === "video"
            //     && get_browser() === "safari"
            // ) {
            //     show_loader = true;
            // }
            if (show_loader) {
                $(CHV.obj.image_viewer.loader).css("display", "block");
            } else {
                CHV.fn.viewerLoadImage();
            }
        }
        new MutationObserver(() => {
            if (
                $("html").height() > $(window).innerHeight() &&
                !$("html").hasClass("scrollbar-y")
            ) {
                $("html").addClass("scrollbar-y");
                $(document).data({
                    width: $(this).width(),
                    height: $(this).height(),
                });
            }
        }).observe(document, { childList: true });
        $(document).on("keyup", function (e) {
            var $this = $(e.target),
                event = e.originalEvent;
            if ($this.is(":input") || $("#fullscreen-modal:visible").exists()) {
                return;
            } else {
                if (
                    CHV.obj.image_viewer.$navigation.exists() &&
                    (event.key == "ArrowLeft" || event.key == "ArrowRight")
                ) {
                    var navigation_jump_url = $(
                        "[data-action=" + (event.key == "ArrowLeft" ? "prev" : "next") + "]",
                        CHV.obj.image_viewer.$navigation
                    ).attr("href");
                    if (
                        typeof navigation_jump_url !== "undefined" &&
                        navigation_jump_url !== ""
                    ) {
                        window.location = $(
                            "[data-action=" + (event.key == "ArrowLeft" ? "prev" : "next") + "]",
                            CHV.obj.image_viewer.$navigation
                        ).attr("href");
                    }
                }
            }
        });
    }

    $(document).on("click", CHV.obj.image_viewer.container + " img", function (e) {
            if($(CHV.obj.image_viewer.loader).exists()) {
                $(CHV.obj.image_viewer.loader).trigger("click");
                return;
            }
            $(this).toggleClass("zoom-natural");
        })
        .on("contextmenu", CHV.obj.image_viewer.container, function (e) {
            if (!CHV.obj.config.image.right_click) {
                e.preventDefault();
                return false;
            }
        });

    $(document).on(
        "contextmenu",
        "html.device-mobile a.image-container",
        function (e) {
            e.preventDefault();
            e.stopPropagation();
        }
    );

    $(document).on("keyup", "input[data-dashboard-tool]", function (e) {
        if (e.key == "Enter") {
            var $button = $("[data-tool=" + $(this).data("dashboard-tool") + "]");
            $button.click();
        }
    });

    $(document).on("click", "[data-action=dashboardTool]", function (e) {
        e.preventDefault();
        var body = $(this).data("body") || null;
        var args = $(this).data("args") || {};
        var dataSet = $(this).data("data") || null;
        var data = dataSet ? $.extend({}, dataSet) : null;
        var url = $(this).data("ajax-url");
        var method = $(this).data("ajax-method") || "GET";
        var redirect = $(this).data("ajax-redirect") || null;
        var successMessage = $(this).data("ajax-success-message") || null;
        for (var key in data) {
            var $input;
            var val = $(data[key]).val();
            if ($(data[key]).prop("disabled") || !val) {
                return;
            }
            $input = $(data[key]);
            if (!$input[0].validity.valid) {
                $input[0].reportValidity();
                return;
            }
            data[key] = val;
            if(body) {
                body = body.replace("{" + key + "}", val);
            }
        }
        for(var key in args) {
            var $input;
            var val = $(args[key]).val();
            $input = $(args[key]);
            if (!$input[0].validity.valid) {
                $input[0].reportValidity();
                return;
            }
            url = url.replace("{" + key + "}", val);
        }
        if(body) {
            data = $.isNumeric(body) ? Number(body) : data;
        }
        var ajaxObj = {
            url: url,
            type: method,
            contentType: "application/json",
            cache: false,
        };
        if (data != null) {
            ajaxObj.data = JSON.stringify(data);
        }
        var $parent = $(this).closest(".input-label");
        var validate = true;
        var message;

        if (validate == false) {
            PF.fn.growl.call(message);
            return;
        }
        PF.fn.loading.inline($(".loading", $parent), {
            size: "small",
            valign: "middle",
        });
        $parent.find(".btn .text").hide();
        $.ajax(ajaxObj)
            .complete(function (XHR) {
                var response = XHR.responseJSON;
                $(".loading", $parent).empty();
                $parent.find(".btn .text").show();
                let isSuccess = XHR.status >= 200 && XHR.status < 300;
                if (isSuccess && redirect) {
                    window.location.href = redirect;
                    return;
                }
                var contentDisposition = XHR.getResponseHeader("Content-Disposition");
                if (isSuccess && contentDisposition && /attachment/i.test(contentDisposition)) {
                    var filenameMatch = /filename\*?=(?:UTF-8'')?"?([^;"]+)"?/i.exec(contentDisposition);
                    var filename = filenameMatch ? decodeURIComponent(filenameMatch[1]) : "download.json";
                    var blob = new Blob([JSON.stringify(response, null, 2)], { type: "application/json" });
                    var blobUrl = URL.createObjectURL(blob);
                    var $link = $("<a/>", { href: blobUrl, download: filename }).appendTo("body");
                    $link[0].click();
                    $link.remove();
                    URL.revokeObjectURL(blobUrl);
                    return;
                }
                var message = isSuccess
                    ? (successMessage || response)
                    : response.title;
                if(message) {
                    PF.fn.growl.call(message);
                }
            });
    });

    $(document).on("click", "[data-action=openerPostMessage]", function (e) {
        if (!window.opener) return;
        e.preventDefault();
        var target_attr = "data-action-target";
        var $target = $(
            $(this).is("[" + target_attr + "]") ? $(this).attr(target_attr) : this
        );
        var val = $target[$target.is(":input") ? "val" : "html"]();
        window.opener.postMessage({
            id: window.name,
            message: val,
        },
            "*"
        );
    });

    /**
     * USER SIDE LISTING EDITOR
     * -------------------------------------------------------------------------------------------------
     */

    $(document).on("click", "[data-action=list-tools] [data-action]", function (
        e
    ) {
        var $this = $(e.target),
            $list_item = $this.closest("[data-id]");
        if (
            $list_item &&
            $list_item.find("[data-action=select]").exists() &&
            (e.ctrlKey || e.metaKey) &&
            e.altKey
        ) {
            CHV.fn.list_editor.toggleSelectItem(
                $list_item, !$list_item.hasClass("selected")
            );
            e.preventDefault();
            e.stopPropagation();
        }
    });

    PF.fn.listing.ajax.callback = function (XHR) {
        if (XHR.status !== 200) return;
        CHV.fn.list_editor.selectionCount();
    };

    $(document).on("click", "[data-action=share]", function (e) {
        if($(PF.obj.modal.selectors.box).exists()) {
            return;
        }
        var $list_item;
        if ($('.viewer:visible').exists()) {
            $list_item = $(PF.obj.listing.selectors.list_item + '[data-id=' + $('.viewer').attr('data-id') + ']', '.content-listing').first();
        } else {
            $list_item = $(this).closest(PF.obj.listing.selectors.list_item).first();
        }
        var url;
        var image;
        var title;
        var link;
        var modal_tpl;
        var modal_sel = "#modal-share";
        var $share_embed = $("[data-content=share-embed-codes]", modal_sel);
        var embed_objects = [];
        $("textarea", $share_embed).html("");
        if ($list_item.exists() && $list_item.attr("data-type") === "image" && $list_item.attr("data-object")) {
            var embed_image = JSON.parse(decodeURIComponent($list_item.attr("data-object")));
            if ("url" in embed_image) {
                embed_objects.push({ image: embed_image });
            }
        }
        if (embed_objects.length > 0) {
            CHV.fn.fillEmbedCodes(embed_objects, $share_embed, "html", true);
        }
        $share_embed.toggleClass("hidden", embed_objects.length === 0);
        if ($list_item.exists()) {
            modal_tpl = CHV.fn.modal.getTemplateWithPreview(modal_sel, $list_item);
            if (typeof $list_item.attr("data-type") === "undefined") {
                console.error("Error: data-type not defined");
                return;
            }
            link = $list_item.find('.list-item-desc-title-link').first();
            image = $list_item.find('.image-container img').first().attr('src');
            url = $list_item.attr('data-url-short');
        } else {
            modal_tpl = $(modal_sel).html();
            dealing_with = CHV.obj.resource.type;
            url = CHV.obj.resource.url_short;
            image = 'img_viewer' in CHV.obj
                ? CHV.obj.image_viewer.image.display.url
                : null;
            link = $(".header > h1 > a");
        }
        title = encodeURIComponent(link.text());
        var privacy = $list_item.attr("data-privacy") || CHV.obj.resource.privacy;
        var privacy_notes = '';
        switch (privacy) {
            case 'private_but_link':
                privacy_notes = PF.fn._s('Note: This content is private but anyone with the link will be able to see this.');
                break;
            case 'password':
                privacy_notes = PF.fn._s('Note: This content is password protected. Remember to pass the content password to share.');
                break;
            case 'private':
                privacy_notes = PF.fn._s('Note: This content is private. Change privacy to "public" to share.');
                break;
        }
        modal_tpl = modal_tpl
            .replaceAll('__url__', url)
            .replaceAll('__image__', image)
            .replaceAll('__title__', title)
            .replaceAll('__privacy__', privacy)
            .replaceAll('__privacy_notes__', privacy_notes);
        PF.fn.modal.call({
            type: "html",
            buttons: false,
            template: modal_tpl,
        });
    });

    $(document).on("click", "[data-action=list-tools] [data-action]", function (
        e
    ) {
        if (e.isPropagationStopped()) return false;

        var $pop_box = $(this).closest(".pop-box");
        if ($pop_box.exists() && !$pop_box.is(":visible")) {
            // Triggered (keyboard) from a closed menu, don't open it
            e.stopPropagation();
        }

        var $list_item;
        if ($('.viewer:visible').exists()) {
            $list_item = $(PF.obj.listing.selectors.list_item + '[data-id=' + $('.viewer').attr('data-id') + ']', '.content-listing').first();
        } else {
            $list_item = $(this).closest(PF.obj.listing.selectors.list_item).first();
        }
        var id = $list_item.attr("data-id");

        if (typeof $list_item.attr("data-type") !== "undefined") {
            dealing_with = $list_item.attr("data-type");
        } else {
            console.error("Error: data-type not defined");
            return;
        }

        var $targets = $("[data-type=" + dealing_with + "][data-id=" + id + "]");
        var dealing_with;

        switch ($(this).data("action")) {
            case "select":
                CHV.fn.list_editor.toggleSelectItem(
                    $list_item, !$list_item.hasClass("selected")
                );
                break;

            case "edit":
                var modal_source = "[data-modal=form-edit-single]";
                switch (dealing_with) {
                    case "image":
                        if(!$list_item.attr("data-tags")) {
                            var image = JSON.parse(
                                decodeURIComponent($list_item.attr("data-object"))
                            );
                            $list_item.attr("data-tags", image.tags_string);
                        }
                        $("[name=form-image-title]", modal_source).attr({
                            value: $list_item.attr("data-title"),
                            autocomplete: "off"
                        });
                        $("[name=form-image-tags]", modal_source).attr({
                            value: $list_item.attr("data-tags"),
                            autocomplete: "off"
                        });
                        $("[name=form-image-description]", modal_source).html(
                            PF.fn.htmlEncode($list_item.attr("data-description"))
                        );
                        $("[name=form-album-id]", modal_source)
                            .find("option")
                            .removeAttr("selected");
                        $("[name=form-album-id]", modal_source)
                            .find(
                                '[value="' +
                                $list_item
                                    .data(dealing_with == "image" ? "album-id" : "id") +
                                '"]'
                            )
                            .attr("selected", true);

                        $("[name=form-category-id]", modal_source)
                            .find("option")
                            .removeAttr("selected");
                        $("[name=form-category-id]", modal_source)
                            .find('[value="' + $list_item.attr("data-category-id") + '"]')
                            .attr("selected", true);

                        $("[name=form-nsfw]", modal_source).attr(
                            "checked",
                            $list_item.attr("data-flag") == "unsafe"
                        );

                        // Just in case...
                        $("[name=form-album-name]", modal_source).attr({ value: "", autocomplete: "off" });
                        $("[name=form-album-description]", modal_source).html("");
                        $("[name=form-privacy]", modal_source)
                            .find("option")
                            .removeAttr("selected");

                        break;
                    case "album":
                        $("[data-action=album-switch]", modal_source).remove();
                        $("[name=form-album-name]", modal_source).attr({
                            value: $list_item.attr("data-name"),
                            autocomplete: "off"
                        });
                        $("[name=form-album-description]", modal_source).html(
                            PF.fn.htmlEncode($list_item.attr("data-description"))
                        );
                        $("[name=form-privacy]", modal_source)
                            .find("option")
                            .removeAttr("selected");
                        $("[name=form-privacy]", modal_source)
                            .find('[value="' + $list_item.attr("data-privacy") + '"]')
                            .attr("selected", true);
                        if ($list_item.attr("data-privacy") == "password") {
                            $("[data-combo-value=password]").show();
                            $("[name=form-album-password]", modal_source).attr(
                                "value",
                                $list_item.attr("data-password")
                            );
                        } else {
                            $("[data-combo-value=password]").hide();
                            $("[name=form-album-password]", modal_source).attr("value", "");
                        }
                        break;
                }

                PF.fn.modal.call({
                    type: "html",
                    template: CHV.fn.modal.getTemplateWithPreview(modal_source, $list_item),
                    ajax: {
                        url: PF.obj.config.json_api,
                        deferred: {
                            success: function (XHR) {
                                CHV.fn.list_editor.updateItem(
                                    "[data-type=" + dealing_with + "][data-id=" + id + "]",
                                    XHR.responseJSON[dealing_with],
                                    "edit"
                                );
                            },
                        },
                    },
                    confirm: function () {
                        var $modal = $(PF.obj.modal.selectors.root);
                        var $form = $modal.find("form");
                        if(!PF.fn.form.validateForm($form)) {
                            return false;
                        }
                        if (!PF.fn.form_modal_has_changed()) {
                            PF.fn.modal.close();
                            return;
                        }

                        PF.obj.modal.form_data = {
                            action: "edit", // use the same method applied in viewer
                            edit: $list_item.attr("data-type"),
                            single: true,
                            owner: CHV.obj.resource.user.id,
                            editing: {
                                id: id,
                                description: $(
                                    "[name=form-" + dealing_with + "-description]",
                                    $modal
                                ).val(),
                            },
                        };

                        switch (dealing_with) {
                            case "image":
                                PF.obj.modal.form_data.editing.title = $(
                                    "[name=form-image-title]",
                                    $modal
                                ).val();
                                PF.obj.modal.form_data.editing.tags = $(
                                    "[name=form-image-tags]",
                                    $modal
                                ).val();
                                PF.obj.modal.form_data.editing.category_id =
                                    $("[name=form-category-id]", $modal).val() || null;
                                PF.obj.modal.form_data.editing.nsfw = $(
                                    "[name=form-nsfw]",
                                    $modal
                                ).prop("checked") ?
                                    1 :
                                    0;
                                break;
                            case "album":
                                PF.obj.modal.form_data.editing.name = $(
                                    "[name=form-album-name]",
                                    $modal
                                ).val();
                                PF.obj.modal.form_data.editing.privacy = $(
                                    "[name=form-privacy]",
                                    $modal
                                ).val();
                                if (PF.obj.modal.form_data.editing.privacy == "password") {
                                    PF.obj.modal.form_data.editing.password = $(
                                        "[name=form-album-password]",
                                        $modal
                                    ).val();
                                }
                                break;
                        }

                        PF.obj.modal.form_data.editing.new_album = $(
                            "[data-content=form-new-album]",
                            $modal
                        ).is(":visible");

                        if (PF.obj.modal.form_data.editing.new_album) {
                            PF.obj.modal.form_data.editing.album_name = $(
                                "[name=form-album-name]",
                                $modal
                            ).val();
                            PF.obj.modal.form_data.editing.album_privacy = $(
                                "[name=form-privacy]",
                                $modal
                            ).val();
                            if (PF.obj.modal.form_data.editing.album_privacy == "password") {
                                PF.obj.modal.form_data.editing.album_password = $(
                                    "[name=form-album-password]",
                                    $modal
                                ).val();
                            }
                            PF.obj.modal.form_data.editing.album_description = $(
                                "[name=form-album-description]",
                                $modal
                            ).val();
                        } else {
                            PF.obj.modal.form_data.editing.album_id = $(
                                "[name=form-album-id]",
                                $modal
                            ).val();
                        }

                        return true;
                    },
                });
                break;

            case "create-album":
            case "move": // Move or create album
                var template = $(this).data("action") == "move" ?
                    "form-move-single" :
                    "form-create-album",
                    modal_source = "[data-modal=" + template + "]";
                $("[name=form-album-id]", modal_source)
                    .find("option")
                    .removeAttr("selected");
                $("[name=form-album-id]", modal_source)
                    .find(
                        '[value="' +
                        $list_item.attr(dealing_with == "image" ? "data-album-id" : "data-id") +
                        '"]'
                    )
                    .attr("selected", true);
                $("[name=form-album-name]", modal_source).attr({ value: "", autocomplete: "off" });
                $("[name=form-album-description]", modal_source).html("");
                $("[name=form-privacy]", modal_source)
                    .find("option")
                    .removeAttr("selected");

                PF.fn.modal.call({
                    type: "html",
                    template: CHV.fn.modal.getTemplateWithPreview(modal_source, $targets),
                    ajax: {
                        url: PF.obj.config.json_api,
                        deferred: {
                            success: function (XHR) {
                                CHV.fn.list_editor.updateMoveItemLists(
                                    XHR.responseJSON,
                                    dealing_with,
                                    $targets
                                );
                                if(template === "form-create-album") {
                                    window.location = XHR.responseJSON.image.album.url;
                                }
                            },
                        },
                    },
                    load: function () {
                        //$("[name=form-album-id]", PF.obj.modal.selectors.root).focus();
                    },
                    confirm: function () {
                        var $modal = $(PF.obj.modal.selectors.root);
                        var $form = $modal.find("form");
                        if(!PF.fn.form.validateForm($form)) {
                            return false;
                        }

                        if (!PF.fn.form_modal_has_changed()) {
                            PF.fn.modal.close();
                            return;
                        }

                        PF.obj.modal.form_data = {
                            action: "edit", // use the same method applied in viewer
                            edit: $list_item.attr("data-type"),
                            single: true,
                            owner: CHV.obj.resource.user.id,
                            editing: {
                                id: id,
                            },
                        };

                        PF.obj.modal.form_data.editing.new_album = $(
                            "[data-content=form-new-album]",
                            $modal
                        ).is(":visible");

                        if (PF.obj.modal.form_data.editing.new_album) {
                            PF.obj.modal.form_data.editing.album_name = $(
                                "[name=form-album-name]",
                                $modal
                            ).val();
                            PF.obj.modal.form_data.editing.album_privacy = $(
                                "[name=form-privacy]",
                                $modal
                            ).val();
                            if (PF.obj.modal.form_data.editing.album_privacy == "password") {
                                PF.obj.modal.form_data.editing.album_password = $(
                                    "[name=form-album-password]",
                                    $modal
                                ).val();
                            }
                            PF.obj.modal.form_data.editing.album_description = $(
                                "[name=form-album-description]",
                                $modal
                            ).val();
                        } else {
                            PF.obj.modal.form_data.editing.album_id = $(
                                "[name=form-album-id]",
                                $modal
                            ).val();
                        }

                        return true;
                    },
                });

                break;

            case "approve":
                PF.fn.modal.call({
                    type: "html",
                    template: CHV.fn.modal.getTemplateWithPreview("[data-modal=form-approve-single]", $list_item),
                    button_submit: PF.fn._s("Confirm"),
                    ajax: {
                        url: PF.obj.config.json_api,
                        deferred: {
                            success: function (XHR) {
                                CHV.fn.list_editor.removeFromList(
                                    $list_item,
                                    PF.fn._s("The content has been approved.")
                                );
                            },
                        },
                    },
                    confirm: function () {
                        PF.obj.modal.form_data = {
                            action: "approve",
                            single: true,
                            approve: $list_item.attr("data-type"),
                            approving: {
                                id: id,
                            },
                        };
                        return true;
                    },
                });
                break;
            case "delete":
                PF.fn.modal.call({
                    type: "html",
                    template: CHV.fn.modal.getTemplateWithPreview("[data-modal=form-delete-single]", $list_item),
                    button_submit: PF.fn._s("Confirm"),
                    ajax: {
                        url: PF.obj.config.json_api,
                        deferred: {
                            success: function (XHR) {
                                if (dealing_with == "album") {
                                    $("[name=form-album-id]", "[data-modal]")
                                        .find('[value="' + id + '"]')
                                        .remove();
                                    CHV.fn.list_editor.updateUserCounters(
                                        "image",
                                        XHR.responseJSON.success.affected,
                                        "-"
                                    );
                                }
                                CHV.fn.list_editor.deleteFromList($list_item);
                                CHV.fn.listingViewer.close();
                            },
                        },
                    },
                    confirm: function () {
                        PF.obj.modal.form_data = {
                            action: "delete",
                            single: true,
                            delete: $list_item.attr("data-type"),
                            deleting: {
                                id: id,
                            },
                        };
                        return true;
                    },
                });

                break;

            case "flag":
                $.ajax({
                    type: "POST",
                    data: {
                        action: "edit",
                        edit: "image",
                        single: true,
                        editing: {
                            id: id,
                            nsfw: $list_item.attr("data-flag") == "unsafe" ? 0 : 1,
                        },
                    },
                }).complete(function (XHR) {
                    var response = XHR.responseJSON;
                    if (response.status_code == 200) {
                        var flag = response.image.nsfw == 1 ? "unsafe" : "safe";
                        $targets.attr("data-flag", flag).data("flag", flag);
                    } else {
                        PF.fn.growl.call(response.error.message);
                    }
                    CHV.fn.list_editor.selectionCount();
                });
                break;

            case "slideshow":
                PF.fn.close_pops();
                if ($(".viewer:visible").exists()) {
                    $list_item = CHV.fn.listingViewer.getItem();
                    CHV.fn.listingViewer.close(true);
                }
                CHV.fn.slideshow.start(
                    $list_item.closest(PF.obj.listing.selectors.content_listing),
                    "next",
                    $list_item
                );
                break;
        }
    });

    $(".pop-box-menu a", "[data-content=list-selection]").click(function (e) {
        if ($(this).closest(".disabled").exists()) {
            e.preventDefault();
            e.stopPropagation();
            return;
        }
        var $content_listing = $(PF.obj.listing.selectors.content_listing_visible);

        if (typeof $content_listing.data("list") !== "undefined") {
            dealing_with = $content_listing.data("list");
        } else {
            console.error("Error: data-list not defined");
            return;
        }

        var $targets = $(
            PF.obj.listing.selectors.list_item + ".selected",
            $content_listing
        ),
            ids = $.map($targets, function (e, i) {
                return $(e).data("id");
            });

        PF.fn.close_pops();
        if ($(this).data("action") !== 'list-select-all') {
            e.stopPropagation();
        }

        switch ($(this).data("action")) {
            case "get-embed-codes":
                var template = "[data-modal=form-embed-codes]";
                var objects = [];
                $("textarea", template).html("");
                $targets.each(function () {
                    var aux = {
                        image: JSON.parse(decodeURIComponent($(this).data("object"))),
                    };
                    if ("url" in aux.image) {
                        objects.push(aux);
                    }
                });
                CHV.fn.fillEmbedCodes(objects, template, "html", true);
                PF.fn.modal.call({
                    type: "html",
                    template: CHV.fn.modal.getTemplateWithPreviews(template, $targets),
                    buttons: false,
                });


                break;

            case "list-clear-selection":
                CHV.fn.list_editor.clearSelected();
                break;

            case "list-select-all":
                CHV.fn.list_editor.selectAll(e);
                break;

            case "move":
            case "create-album":
                var template = $(this).data("action") == "move" ?
                    "form-move-multiple" :
                    "form-create-album",
                    modal_source = "[data-modal=" + template + "]",
                    dealing_id_data = /image/.test(dealing_with) ? "album-id" : "id";

                $("[name=form-album-id]", modal_source).find('[value="null"]').remove();

                $("[name=form-album-id]", modal_source)
                    .find("option")
                    .removeAttr("selected");

                $("[name=form-album-name]", modal_source).attr({ value: "", autocomplete: "off" });
                $("[name=form-album-description]", modal_source).html("");
                $("[name=form-privacy]", modal_source)
                    .find("option")
                    .removeAttr("selected");

                var album_id = $targets.first().data(dealing_id_data),
                    same_album = true;

                $targets.each(function () {
                    if ($(this).data(dealing_id_data) !== album_id) {
                        same_album = false;
                        return false;
                    }
                });

                if (!same_album) {
                    $("[name=form-album-id]", modal_source).prepend(
                        '<option value="null">' +
                        PF.fn._s("Select existing album") +
                        "</option>"
                    );
                }

                $("[name=form-album-id]", modal_source)
                    .find(
                        '[value="' +
                        (same_album ? $targets.first().data(dealing_id_data) : "null") +
                        '"]'
                    )
                    .attr("selected", true);

                PF.fn.modal.call({
                    type: "html",
                    template: CHV.fn.modal.getTemplateWithPreviews(modal_source, $targets),
                    ajax: {
                        url: PF.obj.config.json_api,
                        deferred: {
                            success: function (XHR) {
                                CHV.fn.list_editor.updateMoveItemLists(
                                    XHR.responseJSON,
                                    dealing_with,
                                    $targets
                                );
                                if(template === "form-create-album") {
                                    window.location = XHR.responseJSON.album.url;
                                }
                            },
                        },
                    },
                    load: function () {
                        if (template == "form-move-multiple") {
                            //$("[name=form-album-id]", PF.obj.modal.selectors.root).focus();
                        }
                    },
                    confirm: function () {
                        var $modal = $(PF.obj.modal.selectors.root);
                        var new_album = false;
                        var $form = $modal.find("form");
                        if(!PF.fn.form.validateForm($form)) {
                            return false;
                        }
                        if ($("[data-content=form-new-album]", $modal).is(":visible")) {
                            new_album = true;
                        }
                        if (!PF.fn.form_modal_has_changed()) {
                            PF.fn.modal.close();
                            return;
                        }

                        PF.obj.modal.form_data = {
                            action: new_album ? "create-album" : "move",
                            type: dealing_with,
                            owner: CHV.obj.resource.user.id,
                            multiple: true,
                            album: {
                                ids: ids,
                                new: new_album,
                            },
                        };

                        if (new_album) {
                            PF.obj.modal.form_data.album.name = $(
                                "[name=form-album-name]",
                                $modal
                            ).val();
                            PF.obj.modal.form_data.album.privacy = $(
                                "[name=form-privacy]",
                                $modal
                            ).val();
                            if (PF.obj.modal.form_data.album.privacy == "password") {
                                PF.obj.modal.form_data.album.password = $(
                                    "[name=form-album-password]",
                                    $modal
                                ).val();
                            }
                            PF.obj.modal.form_data.album.description = $(
                                "[name=form-album-description]",
                                $modal
                            ).val();
                        } else {
                            PF.obj.modal.form_data.album.id = $(
                                "[name=form-album-id]",
                                $modal
                            ).val();
                        }

                        return true;
                    },
                });

                break;

            case "approve":
                PF.fn.modal.call({
                    template: CHV.fn.modal.getTemplateWithPreviews("[data-modal=form-approve-multiple]", $targets),
                    button_submit: PF.fn._s("Confirm"),
                    ajax: {
                        url: PF.obj.config.json_api,
                        deferred: {
                            success: function (XHR) {
                                CHV.fn.list_editor.removeFromList(
                                    $targets,
                                    PF.fn._s("The content has been approved.")
                                );
                            },
                        },
                    },
                    confirm: function () {
                        PF.obj.modal.form_data = {
                            action: "approve",
                            from: "list",
                            approve: dealing_with,
                            multiple: true,
                            approving: {
                                ids: ids,
                            },
                        };

                        return true;
                    },
                });

                break;

            case "delete":
                PF.fn.modal.call({
                    template: CHV.fn.modal.getTemplateWithPreviews("[data-modal=form-delete-multiple]", $targets),
                    button_submit: PF.fn._s("Confirm"),
                    ajax: {
                        url: PF.obj.config.json_api,
                        deferred: {
                            success: function (XHR) {
                                // unificar
                                if (dealing_with == "albums") {
                                    $targets.each(function () {
                                        $("[name=form-album-id]", "[data-modal]")
                                            .find('[value="' + $(this).data("id") + '"]')
                                            .remove();
                                    });
                                    CHV.fn.list_editor.updateUserCounters(
                                        "image",
                                        XHR.responseJSON.success.affected,
                                        "-"
                                    );
                                }
                                CHV.fn.list_editor.deleteFromList($targets);
                            },
                        },
                    },
                    confirm: function () {
                        PF.obj.modal.form_data = {
                            action: "delete",
                            from: "list",
                            delete: dealing_with,
                            multiple: true,
                            deleting: {
                                ids: ids,
                            },
                        };

                        return true;
                    },
                });

                break;

            case "assign-category":
                var category_id = $targets.first().data("category-id"),
                    same_category = true;

                $targets.each(function () {
                    if ($(this).data("category-id") !== category_id) {
                        same_category = false;
                        return false;
                    }
                });

                PF.fn.modal.call({
                    type: "html",
                    template: CHV.fn.modal.getTemplateWithPreviews("[data-modal=form-assign-category]", $targets),
                    forced: true,
                    ajax: {
                        url: PF.obj.config.json_api,
                        deferred: {
                            success: function (XHR) {
                                $targets.each(function () {
                                    var response = XHR.responseJSON;
                                    $(this).data("category-id", response.category_id);
                                });
                                CHV.fn.list_editor.clearSelected();
                            },
                        },
                    },
                    confirm: function () {
                        var $modal = $(PF.obj.modal.selectors.root),
                            form_category =
                                $("[name=form-category-id]", $modal).val() || null;

                        if (same_category && category_id == form_category) {
                            PF.fn.modal.close(function () {
                                CHV.fn.list_editor.clearSelected();
                            });
                            return false;
                        }

                        PF.obj.modal.form_data = {
                            action: "edit-category",
                            from: "list",
                            multiple: true,
                            editing: {
                                ids: ids,
                                category_id: form_category,
                            },
                        };
                        return true;
                    },
                });
                break;

            case "flag-safe":
            case "flag-unsafe":
                var action = $(this).data("action"),
                    flag = action == "flag-safe" ? "safe" : "unsafe";

                PF.fn.modal.call({
                    template: CHV.fn.modal.getTemplateWithPreviews("[data-modal=form-" + action + "]", $targets),
                    button_submit: PF.fn._s("Confirm"),
                    ajax: {
                        url: PF.obj.config.json_api,
                        deferred: {
                            success: function (XHR) {
                                $targets.each(function () {
                                    $(this)
                                        .removeClass("safe unsafe")
                                        .addClass(flag)
                                        .removeAttr("data-flag")
                                        .attr("data-flag", flag)
                                        .data("flag", flag);
                                });
                                CHV.fn.list_editor.clearSelected();
                            },
                        },
                    },
                    confirm: function () {
                        PF.obj.modal.form_data = {
                            action: action,
                            from: "list",
                            multiple: true,
                            editing: {
                                ids: ids,
                                nsfw: action == "flag-safe" ? 0 : 1,
                            },
                        };

                        return true;
                    },
                });

                break;
        }

        if (PF.fn.isDevice(["phone", "phablet"])) {
            return false;
        }
    });

    $(document).on("click", "[data-action=disconnect]", function () {
        var $this = $(this),
            connection = $this.data("connection");

        PF.fn.modal.confirm({
            message: $this.data("confirm-message"),
            ajax: {
                data: {
                    action: "disconnect",
                    disconnect: connection,
                    user_id: CHV.obj.resource.user.id,
                },
                deferred: {
                    success: function (XHR) {
                        var response = XHR.responseJSON;
                        $("[data-connection=" + connection + "]").fadeOut(function () {
                            $($("[data-connect=" + connection + "]")).fadeIn();
                            $(this).remove();
                            if ($("[data-connection]").length == 0) {
                                $("[data-content=empty-message]").show();
                            }
                            // PF.fn.growl.expirable(response.success.message);
                        });
                        if (response.success.redirect !== '') {
                            window.location.href = response.success.redirect;
                        }
                    },
                    error: function (XHR) {
                        var response = XHR.responseJSON;
                        PF.fn.growl.call(response.error.message);
                    },
                },
            },
        });
    });

    $(document).on("click", "[data-action=delete-avatar]", function () {
        var $parent = $(".user-settings-avatar"),
            $loading = $(".loading-placeholder", $parent),
            $top = $("#top-bar");

        $loading.removeClass("hidden");

        PF.fn.loading.inline($loading, {
            center: true,
        });

        $.ajax({
            type: "POST",
            data: {
                action: "delete",
                delete: "avatar",
                owner: CHV.obj.resource.user.id,
            },
        }).complete(function (XHR) {
            $loading.addClass("hidden").empty();
            if (XHR.status == 200) {
                if (CHV.obj.logged_user.id == CHV.obj.resource.user.id) {
                    $("img.user-image", $top).hide();
                    $(".default-user-image", $top).removeClass("hidden");
                }
                $(".default-user-image", $parent).removeClass("hidden").css({
                    opacity: 0,
                });
                $('[data-action="delete-avatar"]', $parent).parent().addClass("soft-hidden");
                $("img.user-image", $parent).fadeOut(function () {
                    $(".default-user-image", $parent).animate({
                        opacity: 1,
                    });
                });
            } else {
                PF.fn.growl.call(
                    PF.fn._s("An error occurred. Please try again later.")
                );
            }
        });
    });

    $(document).on("change", "[data-content=user-avatar-upload-input]", function (
        e
    ) {
        e.preventDefault();
        e.stopPropagation();
        var $this = $(this),
            $parent = $(".user-settings-avatar"),
            $loading = $(".loading-placeholder", ".user-settings-avatar"),
            $top = $("#top-bar"),
            user_avatar_file = $(this)[0].files[0];

        if ($this.data("uploading")) {
            return;
        }
        if (/^image\/.*$/.test(user_avatar_file.type) == false) {
            PF.fn.growl.call(PF.fn._s("Please select a valid image file type."));
            return;
        }
        if (
            user_avatar_file.size > CHV.obj.config.user.avatar_max_filesize.getBytes()
        ) {
            PF.fn.growl.call(
                PF.fn._s(
                    "Please select a picture of at most %s size.",
                    CHV.obj.config.user.avatar_max_filesize
                )
            );
            return;
        }
        var deleteAvatar = $('[data-action="delete-avatar"]');
        $loading.removeClass("hidden");
        PF.fn.loading.inline($loading, {
            center: true,
        });
        $this.data("uploading", true);
        var user_avatar_fd = new FormData();
        user_avatar_fd.append("source", user_avatar_file);
        user_avatar_fd.append("action", "upload");
        user_avatar_fd.append("type", "file");
        user_avatar_fd.append("what", "avatar");
        user_avatar_fd.append("owner", CHV.obj.resource.user.id);
        user_avatar_fd.append("csrf_token", PF.obj.config.csrf_token);
        avatarXHR = new XMLHttpRequest();
        avatarXHR.open("POST", PF.obj.config.json_api, true);
        avatarXHR.send(user_avatar_fd);
        avatarXHR.onreadystatechange = function () {
            if (this.readyState == 4) {
                var response =
                    this.responseType !== "json" ?
                        JSON.parse(this.response) :
                        this.response,
                    image = response.success.image;

                $loading.addClass("hidden").empty();
                if (this.status == 200) {
                    change_avatar = function (parent) {
                        deleteAvatar.parent().removeClass("soft-hidden");
                        $("img.user-image", parent)
                            .attr("src", image.url)
                            .removeClass("hidden")
                            .show();
                    };
                    hide_default = function (parent) {
                        $(".default-user-image", parent).addClass("hidden");
                    };
                    hide_default($parent);
                    $(".btn-alt", $parent).closest("div").show();
                    change_avatar($parent);
                    if (CHV.obj.logged_user.id == CHV.obj.resource.user.id) {
                        change_avatar($top);
                        hide_default($top);
                    }
                } else {
                    PF.fn.growl.call(
                        PF.fn._s("An error occurred. Please try again later.")
                    );
                }

                $this.data("uploading", false);
            }
        };
    });

    $(document).on(
        "change",
        "[data-content=user-background-upload-input]",
        function (e) {
            e.preventDefault();
            e.stopPropagation();

            var $this = $(this),
                $parent = $("[data-content=user-background-cover]"),
                $src = $("[data-content=user-background-cover-src]"),
                $loading = $(".loading-placeholder", $parent),
                $top = $("#top-bar"),
                user_file = $(this)[0].files[0];

            if ($this.data("uploading")) {
                return;
            }

            if (/^image\/.*$/.test(user_file.type) == false) {
                PF.fn.growl.call(PF.fn._s("Please select a valid image file type."));
                return;
            }

            if (
                user_file.size > CHV.obj.config.user.background_max_filesize.getBytes()
            ) {
                PF.fn.growl.call(
                    PF.fn._s(
                        "Please select a picture of at most %s size.",
                        CHV.obj.config.user.background_max_filesize
                    )
                );
                return;
            }

            $loading.removeClass("hidden");

            PF.fn.loading.inline($loading, {
                center: true,
                size: "big",
                color: "#FFF",
            });

            $this.data("uploading", true);

            var user_picture_fd = new FormData();
            user_picture_fd.append("source", user_file);
            user_picture_fd.append("action", "upload");
            user_picture_fd.append("type", "file");
            user_picture_fd.append("what", "background");
            user_picture_fd.append("owner", CHV.obj.resource.user.id);
            user_picture_fd.append("csrf_token", PF.obj.config.csrf_token);
            avatarXHR = new XMLHttpRequest();
            avatarXHR.open("POST", PF.obj.config.json_api, true);
            avatarXHR.send(user_picture_fd);
            avatarXHR.onreadystatechange = function () {
                if (this.readyState == 4) {
                    var response =
                        this.responseType !== "json" ?
                            JSON.parse(this.response) :
                            this.response,
                        image = response.success.image;

                    if (this.status == 200) {
                        var $img = $("<img/>");
                        $img.attr("src", image.url).imagesLoaded(function () {
                            $loading.addClass("hidden").empty();
                            $src
                                .css("background-image", "url(" + image.url + ")")
                                .hide()
                                .fadeIn();
                            $("[data-content=user-change-background]", $parent).removeClass(
                                "hidden"
                            );
                            $($parent).removeClass("no-background");
                            $(".top-user").removeClass("no-background");
                            $("[data-content=user-upload-background]").hide();
                            $("[data-content=user-change-background]").show();
                            $img.remove();
                        });
                    } else {
                        $loading.addClass("hidden").empty();
                        PF.fn.growl.call(
                            PF.fn._s("An error occurred. Please try again later.")
                        );
                    }

                    $this.data("uploading", false);
                }
            };
        }
    );

    $(document).on("keyup change", CHV.str.mainform + " :input", function () {
        if ($(this).is("[name=username]")) {
            $("[data-text=username]").text($(this).val());
        }
    });

    $(document).on("change", CHV.obj.timezone.input, function () {
        var value = $(this).val(),
            $timezone_combo = $("#timezone-combo-" + value);
        $timezone_combo.find("option:first").prop("selected", true);
        $(CHV.obj.timezone.selector).val($timezone_combo.val()).change();
    });
    $(document).on("change", "[id^=timezone-combo-]", function () {
        var value = $(this).val();
        $(CHV.obj.timezone.selector).val(value).change();
    });

    $(document).on("keyup change blur", "[name^=new-password]", function () {
        var $new_password = $("[name=new-password]"),
            $new_password_confirm = $("[name=new-password-confirm]"),
            hide = $new_password.val() == $new_password_confirm.val(),
            $warning = $new_password_confirm
                .closest(".input-password")
                .find(".input-warning");
        if ($warning.exists() == false) {
            $warning = $("[data-message=new-password-confirm]");
        }

        if ($(this).is($new_password_confirm)) {
            $new_password_confirm.data("touched", true);
        }

        if ($new_password_confirm.data("touched")) {
            $warning
                .text(!hide ? $warning.data("text") : "")[!hide ? "removeClass" : "addClass"]("hidden-visibility");
        }
    });

    $(document).on("submit", CHV.obj.mainform, function () {
        switch ($(this).data("type")) {
            case "password":
                var $p1 = $("[name=new-password]", this),
                    $p2 = $("[name=new-password-confirm]", this);
                if ($p1.val() !== "" || $p2.val() !== "") {
                    if ($p1.val() !== $p2.val()) {
                        $p1.highlight();
                        $p2.highlight();
                        PF.fn.growl.call(
                            PF.fn._s("Passwords don't match")
                        );
                        return false;
                    }
                }
                break;
        }
    });

    $(document).on("click", "[data-action=check-for-updates]", function () {
        PF.fn.loading.fullscreen();
        CHV.fn.system.checkUpdates(function (XHR) {
            PF.fn.loading.destroy("fullscreen");
            if (XHR.status !== 200) {
                PF.fn.growl.call(
                    PF.fn._s("An error occurred. Please try again later.")
                );
                return;
            }
            var data = XHR.responseJSON;
            if (
                PF.fn.versionCompare(
                    CHV.obj.system_info.version,
                    data.current_version
                ) == -1
            ) {
                let splitVersion = CHV.obj.system_info.version.split(".");
                let majorVersion = splitVersion[0];
                let minorVersion = majorVersion + '.' + splitVersion[1];
                let upgradeButtonTarget = "_self";
                let upgradeButtonSrc = PF.obj.config.base_url + 'dashboard/upgrade/?csrf_token=' + PF.obj.config.csrf_token;
                let upgradeButtonText = PF.fn._s("Upgrade");
                let upgradeButtonIcon = "fas fa-download";
                if(CHV.obj.system_info.servicing === 'docker') {
                    upgradeButtonTarget = "_blank";
                    upgradeButtonSrc = 'https://v5-docs.chevereto.com/guides/docker/#upgrading';
                    upgradeButtonText = PF.fn._s("Instructions");
                    upgradeButtonIcon = "fa-brands fa-docker";
                }
                PF.fn.modal.simple({
                    title: '<i class="fas fa-arrow-alt-circle-up"></i> ' + PF.fn._s("Chevereto v%s available", data.current_version),
                    message: "<p>" +
                        PF.fn._s("There is a new Chevereto version available with the following release notes.") +
                        ' ' +
                        PF.fn._s("Check %s for a complete changelog since you last upgrade.", '<a href="https://releases.chevereto.com/' + majorVersion + '.X/' + minorVersion + '/' + CHV.obj.system_info.version + '" target="_blank">' + CHV.obj.system_info.version + '<span class="btn-icon fas fas fa-code-branch"></span></a>') +
                        '</p>' +
                        '<textarea class="r4 resize-vertical">' +
                        (typeof data.release_notes === "string" ? data.release_notes.trim() : "") +
                        "</textarea>" +
                        '<p>' +
                        PF.fn._s("Check the %s for alternative update methods.", '<a href="https://chevereto.com/go/v4update" target="_blank">' + PF.fn._s('documentation') + '</a>') +
                        '</p>' +
                        '<div class="btn-container margin-bottom-0">' +
                        '<a href="' +
                        upgradeButtonSrc +
                        '" class="btn btn-input accent" target="' +
                        upgradeButtonTarget +
                        '">' +
                        '<span class="btn-icon ' +
                        upgradeButtonIcon +
                        ' user-select-none"></span>' +
                        '<span class="btn-text user-select-none">' +
                        upgradeButtonText +
                        '</span>' +
                        '</a> ' +
                        '</div>',
                    html: true,
                });
            } else {
                PF.fn.growl.call(
                    PF.fn._s(
                        "This website is running latest %s version",
                        CHEVERETO.edition
                    )
                );
            }
        });
    });

    if (typeof PF.fn.get_url_var("checkUpdates") !== typeof undefined) {
        $("[data-action=check-for-updates]").trigger("click");
    }
    if (typeof PF.fn.get_url_var("upgrade") !== typeof undefined) {
        $("[data-action=upgrade]").trigger("click");
    }
    if (typeof PF.fn.get_url_var("license") !== typeof undefined) {
        $("[data-action='license']").trigger("click");
    }
    if (typeof PF.fn.get_url_var("welcome") !== typeof undefined) {
        PF.fn.modal.call({
            template: $("[data-modal=welcome]").html(),
            buttons: false,
        });
    }
    if (typeof PF.fn.get_url_var("installed") !== typeof undefined) {
        PF.fn.modal.simple({
            title: '<i class="fas fa-code-branch"></i> ' + PF.fn._s("Chevereto v%s installed", CHV.obj.system_info.version),
            message: "<p>" +
                PF.fn._s('Usage of Chevereto Software must be in compliance with the software license terms known as "The Chevereto License".') +
                '</p>' +
                '<div class="btn-container margin-bottom-0">' +
                '<a href="https://chevereto.com/license" target="_blank" class="btn btn-input accent">' +
                '<span class="btn-icon fas fa-file-contract user-select-none"></span>' +
                '<span class="btn-text user-select-none">' +
                PF.fn._s("License agreement") +
                '</span>' +
                '</a> ' +
                '</div>',
            html: true,
        });
    }
    $(document).on("click", "[data-action=system-update]", function (e) {
        if (!$("input#system-update").prop("checked")) {
            PF.fn.growl.call(
                PF.fn._s('Please review the system requirements before proceeding')
            );
            e.preventDefault();
            return;
        }
    });
    $(document).on("click", "[data-action=toggle-storage-https]", function () {
        CHV.fn.storage.toggleHttps(
            $(this).closest("[data-content=storage]").data("storage-id")
        );
    });
    $(document).on("click", "[data-action=toggle-storage-active]", function () {
        CHV.fn.storage.toggleActive(
            $(this).closest("[data-content=storage]").data("storage-id")
        );
    });

    if ($(CHV.fn.uploader.selectors.root).exists()) {
        CHV.fn.uploader.$pasteCatcher = $("<div />", {
            contenteditable: "true",
            id: CHV.fn.uploader.selectors.paste.replace(/#/, ""),
        });
        $("body").append(CHV.fn.uploader.$pasteCatcher);

        // Hack Ctrl/Cmd+V to focus pasteCatcher
        $(document).on("keydown", function (e) {
            if ((e.ctrlKey || e.metaKey) && e.originalEvent.code == 'KeyV' && !$(e.target).is(":input")) {
                PF.fn.keyFeedback.spawn(e);
                CHV.fn.uploader.$pasteCatcher.focus(e);
            }
        });
        document.addEventListener("dragover", function (e) {
            e.preventDefault();
        });
        document.addEventListener("drop", function (e) {
            if (!CHV.obj.config.upload.url) {
                return;
            }
            e.preventDefault();
            var imageUrl = e.dataTransfer.getData('text/html');
            var rex = /src="?([^"\s]+)"?\s*/;
            var url, res;
            url = rex.exec(imageUrl);
            if (url) {
                CHV.fn.uploader.toggle({ show: true });
                CHV.fn.uploader.add({}, url[1]);
            }
        });
        window.addEventListener("paste", CHV.fn.uploader.pasteImageHandler);
    }

    $(document).on("click", "[data-action=like]", function () {
        if (!PF.fn.is_user_logged()) {
            window.location.href = CHV.obj.vars.urls.login;
            return;
        }
        var $this = $(this);
        if ($this.data("XHR")) return;
        $this.data("XHR", true);
        var $object = $(this).is("[data-liked]") ?
            $(this) :
            $(this).closest("[data-liked]");
        var isSingle = !$object.closest("[data-list], .viewer").exists() &&
            typeof CHV.obj.resource !== typeof undefined;
        var liked = $object.is("[data-liked=1]");
        var action = !liked ? "like" : "dislike";
        var content = {
            id: isSingle ?
                CHV.obj.resource.id : $(this).closest("[data-id]").attr("data-id"),
            type: isSingle ?
                CHV.obj.resource.type : $(this).closest("[data-type]").attr("data-type"),
        };
        var $targets = isSingle ?
            $this :
            $("[data-type=" + content.type + "][data-id=" + content.id + "]");
        var ajax = {
            type: "POST",
            data: {
                action: action,
            },
            cache: false,
        };
        ajax.data[action] = {
            object: content.type,
            id: content.id,
        };
        $.ajax(ajax).complete(function (XHR) {
            var response = XHR.responseJSON;
            $this.data("XHR", false);
            if (response.status_code !== 200) {
                PF.fn.growl.call(
                    PF.fn._s("An error occurred. Please try again later.")
                );
                return;
            }
            if (isSingle && typeof response.content !== typeof undefined) {
                $("[data-text=likes-count]").html(response.content.likes);
            }
            $targets.closest("[data-liked]").attr("data-liked", liked ? 0 : 1);
        });
    });

    $(document).on("click", "[data-action=album-cover]", function () {
        var $this = $(this);
        if ($this.data("XHR")) return;
        $this.data("XHR", true);
        var $object = $(this).is("[data-cover]") ?
            $(this) :
            $(this).closest("[data-cover]");
        var covered = $object.is("[data-cover=1]");
        var action = !covered ? "album-cover-set" : "album-cover-unset";
        var $targets = $this.closest("[data-cover]");
        var albumId = $targets.closest("[data-album-id]").attr("data-album-id");
        var imageId = $targets.closest("[data-id]").attr("data-id");
        var ajax = {
            type: "POST",
            data: {
                action: action,
            },
            cache: false,
        };
        ajax.data[action] = {
            "album_id": albumId,
            "image_id": imageId,
        };
        $.ajax(ajax).complete(function (XHR) {
            var response = XHR.responseJSON;
            $this.data("XHR", false);
            if (response.status_code !== 200) {
                PF.fn.growl.call(
                    PF.fn._s("An error occurred. Please try again later.")
                );
                return;
            }
            if (!covered) {
                $("[data-album-id='" + albumId + "'] [data-cover], [data-cover][data-album-id='" + albumId + "']")
                    .attr("data-cover", 0);
            }
            $targets.attr("data-cover", covered ? 0 : 1);
        });
    });

    $(document).on("click", "[data-action=follow]", function () {
        if (!PF.fn.is_user_logged()) {
            PF.fn.modal.call({
                type: "login",
            });
            return;
        }

        var $this = $(this);
        if ($this.data("XHR")) return;
        $this.data("XHR", true);

        var $object = $(this).is("[data-followed]") ?
            $(this) :
            $(this).closest("[data-followed]");
        var isSingle = typeof CHV.obj.resource !== typeof undefined;
        var followed = $object.is("[data-followed=1]");
        var action = !followed ? "follow" : "unfollow";
        var content = {
            id: isSingle ?
                CHV.obj.resource.id : $(this).closest("[data-id]").data("id"),
            type: isSingle ?
                CHV.obj.resource.type : $(this).closest("[data-type]").data("type"),
        };
        var ajax = {
            type: "POST",
            data: {
                action: action,
            },
            cache: false,
        };
        ajax.data[action] = {
            object: content.type,
            id: content.id,
        };
        $.ajax(ajax).complete(function (XHR) {
            var response = XHR.responseJSON;
            $this.data("XHR", false);
            if (response.status_code !== 200) {
                PF.fn.growl.call(
                    PF.fn._s("An error occurred. Please try again later.")
                );
                return;
            }
            if (isSingle) {
                if (typeof response.user_followed !== typeof undefined) {
                    var $followersLabel = $("[data-text=followers-label]");
                    var $followersCount = $("[data-text=followers-count]");
                    if ($followersCount.exists()) {
                        $followersCount.html(
                            response.user_followed.followers
                        );
                    }
                    if($followersLabel.exists()) {
                        var label = {
                            single: $followersLabel.data("label-single"),
                            plural: $followersLabel.data("label-plural"),
                        };
                        $followersLabel.html(
                            PF.fn._n(
                                label.single,
                                label.plural,
                                response.user_followed.followers
                            )
                        );
                    }
                }
            }
            $object.attr("data-followed", followed ? 0 : 1); // Toggle indicator
        });
    });

    $(document).on("click", "[data-action=user_ban],[data-action=user_unban]", function () {
        var $this = $(this);
        if ($this.data("XHR")) return;
        $this.data("XHR", true);
        var $object = $(this).closest("[data-banned]");
        var isSingle = true;
        var banned = $object.is("[data-banned=1]");
        var action = $this.attr("data-action");
        var content = {
            id: isSingle ?
                CHV.obj.resource.id : $(this).closest("[data-id]").data("id"),
            type: isSingle ?
                CHV.obj.resource.type : $(this).closest("[data-type]").data("type"),
        };
        var ajax = {
            type: "POST",
            data: {
                action: action,
            },
            cache: false,
        };
        ajax.data[action] = {
            user_id: content.id,
        };
        $.ajax(ajax).complete(function (XHR) {
            var response = XHR.responseJSON;
            $this.data("XHR", false);
            if (response.status_code !== 200) {
                PF.fn.growl.call(response.error.message);
                return;
            }
            $object.attr("data-banned", banned ? 0 : 1);
        });
    });

    function notifications_scroll() {
        if (PF.fn.isDevice(["phone", "phablet"])) return;
        var $visible_list = $(".top-bar-notifications-list ul", ".top-bar:visible");
        var height;
        var height_auto;
        $visible_list.css("height", ""); // Reset any change
        height = $visible_list.height();
        $visible_list.data("height", height).css("height", "auto");
        height_auto = $visible_list.height();
        if (height_auto > height) {
            $visible_list.height(height);
            $visible_list.closest(".antiscroll-wrap").antiscroll();
        }
    }

    $(document).on("click", "[data-action=top-bar-notifications]", function (e) {
        var _this = this;
        var $this = $(this);
        var $container = $(".top-bar-notifications-container", $this);
        var $list = $(".top-bar-notifications-list", $this);
        var $ul = $("ul", $list);
        var $loading = $(".loading", $container);
        if ($this.data("XHR")) {
            return;
        } else {
            $loading.removeClass("hidden");
            PF.fn.loading.inline($loading, {
                size: "small",
                message: PF.fn._s("loading"),
            });
        }
        $.ajax({
            type: "POST",
            data: {
                action: "notifications",
            },
            cache: false,
        }).complete(function (XHR) {
            var response = XHR.responseJSON;
            if (response.status_code !== 200) {
                PF.fn.growl.call(
                    PF.fn._s("An error occurred. Please try again later.")
                );
                $this.data("XHR", false);
                $loading.addClass("hidden").html("");
                return;
            }
            $this.data("XHR", true);
            $loading.remove();
            if (!response.html) {
                $(".empty", $container).removeClass("hidden");
                return;
            }
            $list.removeClass("hidden");
            $ul.html(response.html);
            notifications_scroll();
            var $li = $("li.new", $ul);
            $li.addClass("transition");
            setTimeout(function () {
                $li.removeClass("new");
                $("[data-content=notifications-counter]", _this)
                    .removeClass("on")
                    .html("0");
                setTimeout(function () {
                    $li.removeClass("transition");
                }, 150);
            }, 1500);
        });
    });

    if (
        $("#g-recaptcha").is(":empty") &&
        CHV.obj.config.captcha.enabled &&
        CHV.obj.config.captcha.sitekey
    ) {
        if(CHV.obj.config.captcha.version == '3' || !CHV.obj.config.captcha.isNeeded) {
            $('label[for="recaptcha_response_field"]').remove();
        }
    }

    $(document).on("click", PF.obj.listing.selectors.list_item + " a.image-container", function (e) {
        var $parent = $(this).closest(PF.obj.listing.selectors.list_item);
        var $loadBtn = $parent.find("[data-action=load-image]");
        if ($loadBtn.length > 0) {
            loadImageListing($loadBtn);
            e.preventDefault();
        }
        return;
    });

    $(document).on("click", PF.obj.listing.selectors.list_item + " [data-action=load-image]", function (e) {
        loadImageListing($(this));
        e.preventDefault();
        e.stopPropagation();
        return;
    });

    $(document).on("click", "#fullscreen-modal [data-action=load-image]", function (e) {
        e.preventDefault();
        var $button = $(this).addClass("list-item-play-gif--loading");
        var $image = $button.siblings("img");
        var src = $image.attr("src").replace(/\.(md|th)(?=\.[^.]+$)/, "");
        $("<img>").attr("src", src).imagesLoaded(function () {
            $image.attr("src", src);
            $button.remove();
            $(PF.obj.listing.selectors.list_item + $button.attr("data-list-item"))
                .find("[data-action=load-image]:not(.list-item-play-gif--loading)")
                .each(function () {
                    loadImageListing($(this));
                });
        });
    });

    function loadImageListing($this) {
        $this.addClass("list-item-play-gif--loading");
        var $parent = $this.closest(PF.obj.listing.selectors.list_item);
        var $imageContainer = $(".image-container", $parent);
        var $image = $("img", $imageContainer);
        var imageSrc = $image.attr("src");
        // alert(imageSrc)
        var md = ".md";
        var mdIndex = imageSrc.lastIndexOf(md);
        if (mdIndex == -1) {
            var md = ".th";
            var mdIndex = imageSrc.lastIndexOf(md);
        }
        var loadSrc =
            imageSrc.substr(0, mdIndex) +
            imageSrc.substr(mdIndex + md.length, imageSrc.length);

        $imageContainer.append($imageContainer.html());
        $load = $parent
            .find(".image-container img")
            .eq(1)
            .attr("src", loadSrc)
            .addClass("hidden");
        $load.imagesLoaded(function () {
            $this.remove();
            // Keep the static thumb as poster for view transitions
            $image.addClass("hidden list-item-gif-poster");
            $imageContainer.addClass("list-item-gif-playing");
            $(this.elements).show().removeClass("hidden");
        });
    }

    $(document).on("click", "#album [data-tab=tab-embeds]", function (e) {
        e.preventDefault;
        CHV.fn.album.showEmbedCodes();
    });

    if ($("body").is("#upload")) {
        CHV.fn.uploader.toggle({
            show: true,
        });
    }

    $(document).on("keyup", function (e) {
        if ($(e.target).is(":input") || (e.ctrlKey || e.metaKey || e.altKey)) {
            return;
        }
        if (CHV.fn.slideshow.isShown()) {
            return;
        }
        var isModalVisible = $("#fullscreen-modal:visible").exists();
        var $viewer = $(".viewer");
        var $listSelection = $(".list-selection:visible");
        var $listTools = $listSelection.find("[data-content=pop-selection]:visible:not(.disabled)");
        var viewerShown = $("body").hasClass("--viewer-shown");
        var uploaderShown = $(CHV.fn.uploader.selectors.root + CHV.fn.uploader.selectors.show).exists();
        var keyCode = e.originalEvent.code;
        if (e.originalEvent.code === 'Escape') {
            if (isModalVisible) {
                return;
            }
            if (uploaderShown) {
                CHV.fn.uploader.toggle({ reset: false });
            }
        }
        if ($viewer.exists() && viewerShown) {
            if (isModalVisible) {
                return;
            }
            if (keyCode in CHV.fn.listingViewer.keys) {
                var direct = ["KeyW", "Escape", "ArrowLeft", "ArrowRight"];
                var action = CHV.fn.listingViewer.keys[keyCode];
                if (direct.indexOf(keyCode) == -1) {
                    $("[data-action=" + action + "]", CHV.fn.listingViewer.selectors.root).click();
                } else {
                    if (action in CHV.fn.listingViewer) {
                        CHV.fn.listingViewer[action]();
                    }
                }
                PF.fn.keyFeedback.spawn(e);
            }
            return;
        }
        var $button;
        var keyMapListing = {
            'Period': 'list-select-all',
            'KeyK': 'get-embed-codes',
            'KeyZ': 'list-clear-selection',
            'KeyA': 'create-album',
            'KeyM': 'move',
            'KeyO': 'approve',
            'Delete': 'delete',
            'Backspace': 'delete',
            'KeyC': 'assign-category',
            'KeyV': 'flag-safe',
            'KeyF': 'flag-unsafe',
            'KeyH': 'album-cover',
        }
        var keyMapResource = {
            'KeyE': 'edit',
            'KeyL': 'like',
            'KeyS': 'share',
            'KeyJ': 'sub-album',
            'KeyP': 'upload-to-album',
        }
        var action = keyMapListing[keyCode] || keyMapResource[keyCode];
        if (typeof action == typeof undefined) {
            return;
        }
        if ($listSelection.exists()) {
            if (!viewerShown && !isModalVisible) {
                if (action === 'list-select-all'
                    || parseInt($('[data-text=selection-count]:visible', $listTools).text()) > 0
                ) {
                    $button = $("li:not(.disabled) [data-action=" + action + "]", $listTools);
                }
            }
        }
        if (typeof $button === typeof undefined) {
            $button = $("[data-action=" + action + "]:visible").not("#content-listing-tabs *, .list-selection *");
            if ($button.length === 0) {
                $button = $("[data-content=resource-menu] [data-action=" + action + "]");
            }
        }
        if ($button instanceof jQuery && $button.length > 0) {
            $button.first().trigger("click");
            PF.fn.keyFeedback.spawn(e);
        }
    });

    $(document).on(
        "click",
        CHV.fn.listingViewer.selectors.root + " [data-action^=viewer-]",
        function () {
            var action = $(this).data("action").substring("viewer-".length);
            if (action in CHV.fn.listingViewer) {
                CHV.fn.listingViewer[action]();
            }
        }
    );

    $(document).on(
        "click",
        "a[data-href]:not([rel=popup-link]):not(.popup-link)",
        function () {
            var data = $(this).attr("data-href");
            var href = $(this).attr("href");
            if (!data && !href) return;
            location.href = href ? href : data;
        }
    );
    function toggleListSelect(that, e) {
        var $item = $(that).closest(PF.obj.listing.selectors.list_item);
        CHV.fn.list_editor.blink($item);
        CHV.fn.list_editor.toggleSelectItem($item);
        PF.fn.keyFeedback.spawn(e);
        e.preventDefault();
        e.stopPropagation();
    }
    var selectableItemSelector = PF.obj.listing.selectors.list_item + ", .image-container";
    $(document).on("mousedown", PF.obj.listing.selectors.list_item, function (e) {
        if (e.button !== 2
            || !$(".list-selection:visible").exists()
            || $(this).closest(CHV.fn.listingViewer.selectors.root).exists()
        ) {
            return;
        }
        e.preventDefault();
    });
    $(document).on("contextmenu click", selectableItemSelector, function (e) {
        if (!$(".list-selection:visible").exists()
            || $(e.target).closest(".list-item-desc").exists()
            || $(this).closest(CHV.fn.listingViewer.selectors.root).exists()
            || (e.type == "click" && !(e.ctrlKey || e.metaKey))
        ) {
            return;
        }
        toggleListSelect(this, e);
    });
    if(navigator.userAgent.match(/(iPad|iPhone|iPod)/i)) {
        var pressTimer;
        $(document)
            .on("mouseup mousemove", selectableItemSelector, function(e) {
                clearTimeout(pressTimer);
                return false;
            })
            .on("mousedown", selectableItemSelector, function(e) {
                var that = this;
                var event = e;
                pressTimer = window.setTimeout(function() {
                    if (!$(".list-selection:visible").exists()
                        || $(that).closest(CHV.fn.listingViewer.selectors.root).exists()) {
                        return;
                    }
                    toggleListSelect(that, event);
                }, 500);
                return false;
            });
    }

    if (typeof CHV.obj.config !== typeof undefined &&
        CHV.obj.config.listing.viewer
    ) {
        $(document).on(
            "click",
            PF.obj.listing.selectors.list_item + "[data-type=image] .image-container",
            function (e) {
                e.preventDefault();
                e.stopPropagation();
                if (e.clientX === 0 && e.clientY === 0) {
                    PF.fn.keyFeedback.spawn(e);
                    return;
                }
                var $item = $(this).closest(PF.obj.listing.selectors.list_item);
                if (!$item.exists()) return;
                if (e.ctrlKey || e.metaKey) {
                    return;
                }
                PF.fn.close_pops();
                CHV.fn.listingViewer.open($item);
            }
        );
    }

    $(document).on(
        "contextmenu",
        CHV.fn.listingViewer.selectors.root,
        function (e) {
            e.preventDefault();
            CHV.fn.listingViewer.zoom();
            PF.fn.keyFeedback.spawn(e);
            return false;
        }
    );

    var UrlParams = PF.fn.deparam(window.location.search);
    if (UrlParams && "viewer" in UrlParams) {
        var $parent = $(PF.obj.listing.selectors.content_listing_visible);
        if ($parent.data("list") == "images") {
            var $item = $(PF.obj.listing.selectors.list_item, $parent)[
                UrlParams.viewer == "next" ? "first" : "last"
            ]();
            CHV.fn.listingViewer.open($item);
        }
    }
    if (UrlParams && "slideshow" in UrlParams) {
        var $slideshowListing = $(PF.obj.listing.selectors.content_listing_visible);
        if ($slideshowListing.data("list") == "images") {
            CHV.fn.slideshow.start($slideshowListing, UrlParams.slideshow);
        }
    }

    $(document).on("click", "[data-content=list-slideshow] [data-action=slideshow]", function (e) {
        e.preventDefault();
        var $container = $(this).closest("[data-content=list-slideshow]");
        if ($container.hasClass("disabled")) {
            return;
        }
        PF.fn.close_pops();
        CHV.fn.slideshow.start($("#" + $container.attr("data-tab")));
    });
    var resizeTimer;
    var loadListingFn = function () {
        // Listing is covered, the close scroll/fullscreen exit runs this again
        if (CHV.fn.slideshow.isShown()) {
            return;
        }
        $(PF.obj.listing.selectors.list_item + ":visible").each(function () {
            var loadBtn = $(this).find('[data-action="load-image"]').first();
            var paramsHidden = PF.fn.parseQueryString(
                $(PF.obj.listing.selectors.list_item + '[data-id=' + $(this).attr("data-id") + ']').closest(".content-listing").data("params-hidden")
            );
            var autoLoad = paramsHidden && "is_animated" in paramsHidden ?
                paramsHidden.is_animated :
                $(this).data("size") <= CHV.obj.config.image.load_max_filesize.getBytes();
            if (loadBtn.exists() && autoLoad && $(this).is_within_viewport(50)) {
                loadImageListing(loadBtn);
            }
        });
    };
    $(window).on("DOMContentLoaded load", function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(loadListingFn, 500);
    });
    $(window).on("resize scroll", function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(loadListingFn, 1000);
    });
    $(document).on("click", "[data-action=logout]", function () {
        let $form = $("form#form-logout");
        $form.submit();
    });

    if(Boolean(window.navigator.vibrate)) {
        $(document).on("click",
            "button, .btn, .pop-btn, .top-btn-el, [data-action], .content-tabs a, .top-bar-logo a, .login-provider-button, .panel-share-networks li a, #image-viewer-loader",
            function(e) {
                if($(this).is("[data-action=top-bar-menu-full]")
                    || e.isPropagationStopped
                    || e.isDefaultPrevented
                ) {
                    return;
                }
                window.navigator.vibrate([0, 15]);
            }
        );
    }

    $(document).on("change keyup", CHV.fn.ctaForm.selectors.rows + " input[name^='cta-']", function() {
        CHV.fn.ctaForm.update($(this));
    });

    $(document).on("click", CHV.fn.ctaForm.selectors.rows + " [data-action=cta-add]", function () {
        CHV.fn.ctaForm.insert($(this));
    });

    $(document).on("click", CHV.fn.ctaForm.selectors.rows + " [data-action=cta-remove]", function () {
        CHV.fn.ctaForm.remove($(this));
        if(CHV.fn.ctaForm.array.length == 0) {
            $(CHV.fn.ctaForm.selectors.root + " " + CHV.fn.ctaForm.selectors.enable).prop("checked", false).trigger("change");
        }

    });
    $(document).on("change", CHV.fn.ctaForm.selectors.root + " " + CHV.fn.ctaForm.selectors.enable, function() {
        let $combo = $(CHV.fn.ctaForm.selectors.combo, CHV.fn.ctaForm.selectors.root);
        let checked = $(this).is(":checked");
        $combo.toggleClass("soft-hidden", !checked);
        if(checked) {
            if(CHV.fn.ctaForm.array.length == 0) {
                CHV.fn.ctaForm.add();
            }
            CHV.fn.ctaForm.render();
        }
        CHV.fn.ctaForm.setEnable(checked ? 1 : 0);
    });

    $(document).on("change keyup", CHV.fn.ctaForm.selectors.root + " input[name^='cta-icon_']", function() {
        let $row = CHV.fn.ctaForm.getRow($(this));
        let $icon = $row.find("label[for^='cta-icon_'] [data-content=icon]");
        $icon.removeClass();
        let iconClass = CHV.fn.ctaForm.getIconClass($(this).val());
        $icon.addClass(iconClass);
    });

    $(document).on("click", "[href^='https://chevereto.com/']", function(e) {
        let $badge = $(this).find(".badge--paid").first();
        if(!$badge.exists()) {
            return;
        }
        let badgeHtml = $badge.clone().removeAttr("data-tooltip title").prop("outerHTML");
        let href = $(this).attr("href");
        let buyFrom = PF.fn._s('Get a license at %s to unlock all features and support.', '<a href="'+href+'" target="_blank">chevereto.com</a>');
        let instructions = PF.fn._s('You can enter your license key in the dashboard panel.');
        let buttonHref = PF.obj.config.base_url + 'dashboard/?license';
        let buttonTarget = "_self";
        let buttonIcon = "fas fa-key";
        let buttonText = PF.fn._s("Enter license");
        if(CHV.obj.system_info.servicing === 'docker') {
            instructions = PF.fn._s('You can upgrade by following the instructions in the documentation.');
            buttonHref = 'https://v5-docs.chevereto.com/guides/docker/#upgrading';
            buttonTarget = "_blank";
            buttonIcon = "fa-brands fa-docker";
            buttonText = PF.fn._s("Instructions");
        }
        e.preventDefault();
        e.stopPropagation();
        PF.fn.modal.simple({
            html: true,
            title: '<i class="fa-solid fa-boxes-packing"></i> Upgrade Chevereto ' + badgeHtml,
            message: "<p>" + buyFrom +
            " " + instructions +  "</p>" +
            '<div class="btn-container margin-bottom-0">' +
            '<a href="' + buttonHref + '" target="' + buttonTarget + '" class="btn btn-input accent">' +
            '<span class="btn-icon ' + buttonIcon + ' user-select-none"></span>' +
            '<span class="btn-text user-select-none">' + buttonText + '</span>' +
            '</a> ' +
            '</div>',
        });
    });
    $("[data-upgrade-auto]").first().trigger("click");
    $(document).on("focus", "input[name='form-album-password']", function() {
        $(this).get(0).type = "text";
    });
    $(document).on("blur", "input[name='form-album-password']", function() {
        $(this).get(0).type = "password";
    });

    $("button[type=submit]", "form").on("click", function(e) {
        e.preventDefault();
        e.stopPropagation();
        $(this).closest("form").trigger("submit");
    });

    var tagAutocompleteItemTpl = $("template#tags-autocomplete-item").html();
    var tagAutocompleteCache = {};
    function autocompleteItems(items, template, $target) {
        var $input = $('input[data-target="#' + $target.attr("id") + '"]');
        var tags = $input.val().split(",").map(s => s.trim());
        $target.empty();
        $.each(items, function(i, item) {
            if(tags.includes(item)) {
                return;
            }
            var itemHtml = template.replace(/%name%/g, PF.fn.htmlEncode(item));
            $target.append($(itemHtml));
        });
    }
    $(document).on("keyup", "input[data-autocomplete=tags]", function(e) {
        var value = $(this).val();
        var tryHandle = /[^\,]*$/.exec(value)[0];
        var $target = $($(this).data("target"));
        tryHandle = tryHandle.trim();
        if(tryHandle.length < 1 || e.key === 'Escape') {
            $target.empty();
            return;
        }
        if(tryHandle in tagAutocompleteCache) {
            autocompleteItems(tagAutocompleteCache[tryHandle], tagAutocompleteItemTpl, $target);
        } else {
            $.ajax({
                url: PF.obj.config.base_url + "tag-autocomplete/",
                data: { q: tryHandle },
                type: "GET",
                dataType: "json",
                cache: true,
            }).always(function (data) {
                if (data.status_code == 200) {
                    tagAutocompleteCache[tryHandle] = data.items;
                    autocompleteItems(data.items, tagAutocompleteItemTpl, $target);
                }
            });
        }
    });
    $(document).on("click", ".content-tags-autocomplete li", function() {
        var value = $(this).text().trim();
        var $parent = $(this).closest('.content-tags-autocomplete');
        var targetId = $parent.attr("id");
        var $target = $('input[data-target="#' + targetId + '"]');
        var targetValue = $target.val();
        var tags = targetValue.split(",").map(s => s.trim());
        $parent.empty();
        if(tags.includes(value)) {
            return;
        }
        tags.pop();
        tags.push(value);
        $target.val(tags.join(", "));
    });
    $(document).on("blur", "input[data-autocomplete=tags]", function() {
        var $target = $($(this).data("target"));
        setTimeout(function() {
            if($target.find(":active").length === 0) {
                $target.empty();
            }
        }, 150);
    });
    $(document).on("click", "[data-action=toggle-password]", function() {
        let $input = $(this).closest(".input-with-button").find("input");
        let isPassword = $input.attr("type") === "password";

        $input.attr("type", isPassword ? "text" : "password");
        $(this)
            .toggleClass("--hide-password", !isPassword)
            .toggleClass("--show-password", isPassword);
    });
    CHV.fn.settingsSearch.init();
    CHV.obj.image_viewerReady.promise.then(PF.fn.setMediaSessionMetadata);
});

async function hashFile(file) {
    const { create64 } = await xxhash();
    const hasher = create64();
    const start = performance.now();
    const reader = file.stream().getReader();
    while (true) {
        const { done, value } = await reader.read();
        if (done) break;
        hasher.update(value);
    }
    const end = performance.now();
    console.log("hashFile took", (end - start).toFixed(2), "ms");
    return hasher.digest().toString(16).padStart(16, '0');
}
