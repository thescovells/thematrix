/**
 * Fast 2D Convex Hull (Monotone Chain Algorithm)
 * Computes the 2D convex hull of a set of 2D points in O(n log n) time.
 * Accepts points as [[x, y], ...] or [{x, y}, ...]
 * Returns the hull vertices in counter-clockwise order.
 */
(function (root, factory) {
    if (typeof define === 'function' && define.amd) {
        define([], factory);
    } else if (typeof module === 'object' && module.exports) {
        module.exports = factory();
    } else {
        root.hull = factory();
    }
}(typeof self !== 'undefined' ? self : this, function () {
    'use strict';

    function cross(a, b, o) {
        return (a[0] - o[0]) * (b[1] - o[1]) - (a[1] - o[1]) * (b[0] - o[0]);
    }

    return function hull(points, concavity) {
        if (!points || points.length === 0) return [];
        
        // Normalize points to [[x, y], ...]
        var pts = points.map(function (p) {
            if (Array.isArray(p)) return [p[0], p[1]];
            return [p.x, p.y];
        });

        // Deduplicate
        var map = {};
        var unique = [];
        for (var i = 0; i < pts.length; i++) {
            var key = pts[i][0] + ':' + pts[i][1];
            if (!map[key]) {
                map[key] = true;
                unique.push(pts[i]);
            }
        }

        if (unique.length <= 1) return unique;
        if (unique.length === 2) return [unique[0], unique[1], unique[0]];

        // Sort points lexicographically (by x, then by y)
        unique.sort(function (a, b) {
            return a[0] === b[0] ? a[1] - b[1] : a[0] - b[0];
        });

        var lower = [];
        for (var i = 0; i < unique.length; i++) {
            while (lower.length >= 2 && cross(lower[lower.length - 2], lower[lower.length - 1], unique[i]) <= 0) {
                lower.pop();
            }
            lower.push(unique[i]);
        }

        var upper = [];
        for (var i = unique.length - 1; i >= 0; i--) {
            while (upper.length >= 2 && cross(upper[upper.length - 2], upper[upper.length - 1], unique[i]) <= 0) {
                upper.pop();
            }
            upper.push(unique[i]);
        }

        upper.pop();
        lower.pop();
        var result = lower.concat(upper);
        // Close polygon loop
        if (result.length > 0) {
            result.push([result[0][0], result[0][1]]);
        }
        return result;
    };
}));
