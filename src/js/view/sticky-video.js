var eaelsvPosition = "";
var eaelsvWidth = 0;
var eaelsvHeight = 0;
var eaelsvDomHeight = 0;
var videoIsActive = "off";
var eaelMakeItSticky = 0;
var scrollHeight = 0;
var players = [];

jQuery(window).on("elementor/frontend/init", function () {
  if (isEditMode) {
    elementor.hooks.addAction(
      "panel/open_editor/widget/eael-sticky-video",
      function (panel, model, view) {
        var interval;

        model.attributes.settings.on("change:eaelsv_sticky_width", function () {
          clearTimeout(interval);

          interval = setTimeout(function () {
            var height = Math.ceil(
              model.getSetting("eaelsv_sticky_width") / 1.78
            );

            model.attributes.settings.attributes.eaelsv_sticky_height = height;
            panel.el.querySelector(
              '[data-setting="eaelsv_sticky_height"]'
            ).value = height;
          }, 250);
        });

        model.attributes.settings.on(
          "change:eaelsv_sticky_height",
          function () {
            clearTimeout(interval);

            interval = setTimeout(function () {
              var width = Math.ceil(
                model.getSetting("eaelsv_sticky_height") * 1.78
              );

              model.attributes.settings.attributes.eaelsv_sticky_width = width;
              panel.el.querySelector(
                '[data-setting="eaelsv_sticky_width"]'
              ).value = width;
            }, 250);
          }
        );
      }
    );
  }

  elementorFrontend.hooks.addAction(
    "frontend/element_ready/eael-sticky-video.default",
    function ($scope, $) {
      $(".eaelsv-sticky-player-close", $scope).hide();

      var element = $scope.find(".eael-sticky-video-player2");
      var sticky = "";
      var autoplay = "";
      var overlay = "";

      sticky = element.data("sticky");
      autoplay = element.data("autoplay");
      eaelsvPosition = element.data("position");
      eaelsvHeight = element.data("sheight");
      eaelsvWidth = element.data("swidth");
      overlay = element.data("overlay");
      scrollHeight = element.data("scroll_height");

      PositionStickyPlayer(eaelsvPosition, eaelsvHeight, eaelsvWidth);

      var playerMedia = eaelsvPlayerMedia( element[0], "eaelsv-player-" + $scope.data("id") );

      if ( ! playerMedia ) {
        return;
      }

      var playerAbc = new Plyr( playerMedia, eaelsvPlyrOptions( playerMedia ) );

      players.push( playerAbc );

      // If element is Sticky video
      if (overlay === "no") {
        // If autoplay is enable
        // previous condition if ('yes' === autoplay && sticky === 'yes')
        if (sticky === "yes") {
          eaelsvDomHeight = GetDomElementHeight(element);
          element.attr("id", "videobox");

          videoIsActive = "on";

          // When play event is cliked
          // Do the sticky process
          PlayerPlay(playerAbc, element);
        }
      }
      // Overlay Operation Started
      if (overlay === "yes" && autoplay === "yes") {
        var ovrlyElmnt = element.prev();
        videoIsActive = "off";

        $(".eael-sticky-video-wrapper > i").hide();
        ovrlyElmnt.css("display", "none");
        playerAbc.play();

        if (sticky === "yes") {
          eaelsvDomHeight = GetDomElementHeight(element);
          element.attr("id", "videobox");
          videoIsActive = "on";
          // When play event is cliked
          // Do the sticky process
          PlayerPlay(playerAbc, element);
        }
      } else if (overlay === "yes") {
        var ovrlyElmnt = element.prev();
        videoIsActive = "off";
        $(ovrlyElmnt).on("click", function () {
          $(".eael-sticky-video-wrapper > i").hide();
          $(this).css("display", "none");
          playerAbc.play();
          if (sticky === "yes") {
            eaelsvDomHeight = GetDomElementHeight(element);
            element.attr("id", "videobox");
            videoIsActive = "on";
            // When play event is cliked
            // Do the sticky process
            PlayerPlay(playerAbc, element);
          }
        });
      }

      playerAbc.on("pause", function (event) {
        videoIsActive = "off";
      });

      playerAbc.on("play", function (event) {
        element
          .closest(".eael-sticky-video-player2")
          .find(".plyr__poster")
          .hide();

        videoIsActive = "on";
      });

      $(".eaelsv-sticky-player-close").on("click", function () {
        element.removeClass("out").addClass("in");
        $(".eael-sticky-video-player2").removeAttr("style");
        playerAbc.pause();
        videoIsActive = "off";
      });

      var setWrapperHeight = function () {
        if (!element.hasClass("out")) {
          element.parent()[0].style.setProperty("height", element.height() + "px", "important");
        }
      };
      setWrapperHeight();
      $(window).resize(setWrapperHeight);
    }
  );
});

jQuery(window).scroll(function () {
    var scrollTop = jQuery(window).scrollTop();
    var scrollBottom = jQuery(document).height() - scrollTop;
    if (scrollBottom > jQuery(window).height() + 400) {



        if (scrollTop >= eaelsvDomHeight) {
            if (videoIsActive == "on") {
                jQuery("#videobox")
                    .find(".eaelsv-sticky-player-close")
                    .css("display", "block");
                jQuery("#videobox").removeClass("in").addClass("out");
                PositionStickyPlayer(eaelsvPosition, eaelsvHeight, eaelsvWidth);
            }
        } else {
            jQuery(".eaelsv-sticky-player-close").hide();
            jQuery("#videobox").removeClass("out").addClass("in");
            jQuery(".eael-sticky-video-player2").removeAttr("style");
        }
    }
});

jQuery(window).on('load', function () {
    jQuery(window).trigger('scroll');
});

function GetHeightFromStyle(style) {
    if (!style) return 0;
    var cssPairs = style.split(";");
    for (var i = 0; i < cssPairs.length; i++) {
        var pair = cssPairs[i].trim(); // Trim any leading/trailing whitespace
        if (pair.indexOf("height") !== -1) {
            return parseFloat(pair.match(/\d+(\.\d+)?/)[0]);
            break;
        }
    }
}
function GetDomElementHeight(elem) {
  var contentHeight = jQuery(elem).parent().height();
  var expHeight = (scrollHeight * contentHeight) / 100;
  var hght = jQuery(elem).parent().offset().top + expHeight;

  return hght;
}

function PositionStickyPlayer(p, h, w) {
  if (p == "top-left") {
    jQuery(".eael-sticky-video-player2.out").css("top", "40px");
    jQuery(".eael-sticky-video-player2.out").css("bottom", "auto");
    jQuery(".eael-sticky-video-player2.out").css("left", "40px");
    jQuery(".eael-sticky-video-player2.out").css("right", "auto");
  }
  if (p == "top-right") {
    jQuery(".eael-sticky-video-player2.out").css("top", "40px");
    jQuery(".eael-sticky-video-player2.out").css("bottom", "auto");
    jQuery(".eael-sticky-video-player2.out").css("right", "40px");
    jQuery(".eael-sticky-video-player2.out").css("left", "auto");
  }
  if (p == "bottom-right") {
    jQuery(".eael-sticky-video-player2.out").css("bottom", "40px");
    jQuery(".eael-sticky-video-player2.out").css("top", "auto");
    jQuery(".eael-sticky-video-player2.out").css("right", "40px");
    jQuery(".eael-sticky-video-player2.out").css("left", "auto");
  }
  if (p == "bottom-left") {
    jQuery(".eael-sticky-video-player2.out").css("bottom", "40px");
    jQuery(".eael-sticky-video-player2.out").css("top", "auto");
    jQuery(".eael-sticky-video-player2.out").css("left", "40px");
    jQuery(".eael-sticky-video-player2.out").css("right", "auto");
  }
  jQuery(".eael-sticky-video-player2.out").css("width", w + "px");
  jQuery(".eael-sticky-video-player2.out").css("height", h + "px");
}

function PlayerPlay(a, b) {
  a.on("play", function (event) {
    eaelsvDomHeight = GetDomElementHeight(b);
    let isOut = b.hasClass('out');
    jQuery(".eael-sticky-video-player2").removeAttr("id").removeClass("out");
    b.attr("id", "videobox");
    if ( isOut ){
      b.addClass('out');
    }
    
    if ( players.length ) {
      players.forEach( function( other, index ) {
        if (a !== other) {
          other.pause();
        }
      } );
    }

    videoIsActive = "on";
    eaelsvPosition = b.data("position");
    eaelsvHeight = b.data("sheight");
    eaelsvWidth = b.data("swidth");
  });
}

function RunStickyPlayer(elem) {
  var wrappers = document.querySelectorAll(
    ".elementor-widget-eael-sticky-video .eael-sticky-video-player2"
  );
  var media = null;

  for (var i = 0; i < wrappers.length && !media; i++) {
    media = eaelsvPlayerMedia(wrappers[i], elem);
  }

  if (!media) {
    return;
  }

  var ovrplyer = new Plyr(media, eaelsvPlyrOptions(media));
  ovrplyer.start();
}

/**
 * The media element of a Sticky Video player: the direct child of the player wrapper
 * that has the given id. The widget renders no text tracks, so the element is returned
 * without any.
 */
function eaelsvPlayerMedia(wrapper, id) {
  var media = null;

  if (!wrapper || !wrapper.children || !id) {
    return null;
  }

  for (var i = 0; i < wrapper.children.length; i++) {
    if (wrapper.children[i].id === id) {
      media = wrapper.children[i];
      break;
    }
  }

  if (!media) {
    return null;
  }

  var tracks = media.querySelectorAll("track");

  for (var j = 0; j < tracks.length; j++) {
    tracks[j].parentNode.removeChild(tracks[j]);
  }

  return media;
}

/**
 * Plyr options for a Sticky Video player.
 *
 * Plyr lets a data-plyr-config attribute override the options passed in code, so this
 * reads only the settings the widget writes there (storage, autoplay, muted, volume,
 * loop), removes the attribute, and always passes the control list explicitly.
 */
function eaelsvPlyrOptions(media) {
  var config = {};

  if (media && media.hasAttribute("data-plyr-config")) {
    try {
      config = JSON.parse(media.getAttribute("data-plyr-config")) || {};
    } catch (error) {
      config = {};
    }
    media.removeAttribute("data-plyr-config");
  }

  var options = {
    controls: [
      "play-large",
      "play",
      "progress",
      "current-time",
      "mute",
      "volume",
      "captions",
      "settings",
      "pip",
      "airplay",
      "fullscreen",
    ],
  };

  if (config.storage && typeof config.storage === "object") {
    options.storage = { enabled: !!config.storage.enabled, key: "plyr" };
  }
  if (config.autoplay !== undefined) {
    options.autoplay = !!config.autoplay;
  }
  if (config.muted !== undefined) {
    options.muted = !!config.muted;
  }
  if (typeof config.volume === "number") {
    options.volume = config.volume;
  }
  if (config.loop && typeof config.loop === "object") {
    options.loop = { active: !!config.loop.active };
  }

  return options;
}
