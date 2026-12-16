
jQuery(document).ready(function($) {
    var popup = $("#cuta-popup-overlay");
    if (!popup.length) return;
    var seconds = parseInt(popup.data("delay"), 10);
    var delay = Number.isFinite(seconds) ? Math.min(60, Math.max(0, seconds)) * 1000 : 3000;
    var previousFocus;
    
    // Show popup after delay
    setTimeout(function() {
        previousFocus = document.activeElement;
        popup.addClass("show");
        popup.find(".cuta-popup-container").trigger("focus");
    }, delay);
    
    // Close popup handlers
    $(".cuta-popup-close, .cuta-popup-dismiss").on("click", function(e) {
        e.preventDefault();
        closePopup();
    });
    
    // Close on overlay click
    popup.on("click", function(e) {
        if (e.target === this) {
            closePopup();
        }
    });
    
    // Close on escape key
    $(document).on("keydown", function(e) {
        if (!popup.hasClass("show")) return;
        if (e.key === "Tab") {
            var items = popup.find("a[href],button:not(:disabled)").toArray();
            if (!items.length) { e.preventDefault(); return; }
            if (e.shiftKey && (document.activeElement === items[0] || !items.includes(document.activeElement))) { e.preventDefault(); items[items.length - 1].focus(); }
            else if (!e.shiftKey && (document.activeElement === items[items.length - 1] || !items.includes(document.activeElement))) { e.preventDefault(); items[0].focus(); }
        }
        if (e.key === "Escape") {
            closePopup();
        }
    });
    
    function closePopup() {
        popup.removeClass("show");
        if (previousFocus && previousFocus.focus) previousFocus.focus();
        
        // Send AJAX request to dismiss popup
        $.ajax({
            url: cuta_popup_ajax.ajax_url,
            type: "POST",
            data: {
                action: "cuta_popup_dismiss",
                nonce: cuta_popup_ajax.nonce
            }
        });
    }
});
