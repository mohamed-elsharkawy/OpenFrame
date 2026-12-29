/**
 * OpenFrame - minimal dependency-free sortable list (HTML5 drag & drop).
 *
 *   ofSortable(container, {
 *       handle: '.drag-handle',   // optional: only drag from this element
 *       onEnd: function () {}     // called after a reorder
 *   });
 *
 * Safe to call again after the container content is re-rendered: the
 * container listeners are attached once, children are re-marked each call.
 */
function ofSortable(container, options) {
    if (!container) {
        return;
    }
    options = options || {};
    container._ofSortableOptions = options;

    var handleSelector = options.handle || null;

    // (Re)mark the current children as draggable.
    Array.prototype.forEach.call(container.children, function (el) {
        if (handleSelector) {
            var handle = el.querySelector(handleSelector);
            if (handle) {
                handle.setAttribute('draggable', 'true');
            }
        } else {
            el.setAttribute('draggable', 'true');
        }
    });

    if (container.getAttribute('data-of-sortable') === '1') {
        return;
    }
    container.setAttribute('data-of-sortable', '1');

    var dragged = null;

    function directChild(node) {
        while (node && node.parentNode !== container) {
            node = node.parentNode;
        }
        return (node && node.parentNode === container) ? node : null;
    }

    container.addEventListener('dragstart', function (e) {
        var el = directChild(e.target);
        if (!el) {
            return;
        }
        dragged = el;
        el.style.opacity = '0.5';
        e.dataTransfer.effectAllowed = 'move';
        try {
            e.dataTransfer.setData('text/plain', '');
        } catch (err) {
            // older browsers require a payload; ignore failures
        }
    });

    container.addEventListener('dragover', function (e) {
        if (!dragged) {
            return;
        }
        e.preventDefault();
        e.dataTransfer.dropEffect = 'move';

        var siblings = Array.prototype.filter.call(container.children, function (el) {
            return el !== dragged;
        });
        var after = null;
        for (var i = 0; i < siblings.length; i++) {
            var box = siblings[i].getBoundingClientRect();
            if (e.clientY < box.top + box.height / 2) {
                after = siblings[i];
                break;
            }
        }

        if (after) {
            container.insertBefore(dragged, after);
        } else {
            container.appendChild(dragged);
        }
    });

    container.addEventListener('drop', function (e) {
        if (dragged) {
            e.preventDefault();
        }
    });

    container.addEventListener('dragend', function () {
        if (!dragged) {
            return;
        }
        dragged.style.opacity = '';
        dragged = null;
        var opts = container._ofSortableOptions || {};
        if (typeof opts.onEnd === 'function') {
            opts.onEnd();
        }
    });
}
