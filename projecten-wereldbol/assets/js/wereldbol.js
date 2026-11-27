/* Projecten Wereldbol – draaiende, versleepbare wereldbol met klikbare projectlocaties. */
(function () {
	'use strict';

	var RAD = Math.PI / 180;
	var MAX_TILT = 70;
	var dataCache = {};

	function loadData(url) {
		if (!dataCache[url]) {
			dataCache[url] = fetch(url, { credentials: 'same-origin' }).then(function (r) {
				if (!r.ok) throw new Error('Wereldbol: kan ' + url + ' niet laden');
				return r.json();
			});
		}
		return dataCache[url];
	}

	function clamp(v, min, max) {
		return Math.max(min, Math.min(max, v));
	}

	function easeInOut(t) {
		return t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2;
	}

	// Kortste hoekverschil in graden (-180..180).
	function angleDelta(from, to) {
		return ((((to - from) % 360) + 540) % 360) - 180;
	}

	function reducedMotion() {
		return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	}

	function Globe(root) {
		this.root = root;
		this.cfg = JSON.parse(root.getAttribute('data-pwb') || '{}');
		this.stage = root.querySelector('.pwb__stage');
		this.canvas = root.querySelector('.pwb__canvas');
		this.ctx = this.canvas.getContext('2d');

		// Rotatie zoals d3 die verwacht: [lambda, phi]. Het midden van de bol is dan (-lambda, -phi).
		this.lambda = -(this.cfg.startLng || 0);
		this.phi = -(this.cfg.tilt || 0);
		this.velocity = 0;
		this.dragging = false;
		this.hovering = false;
		this.resumeAt = 0;
		this.anim = null;
		this.active = null;
		this.visible = true;
		this.size = 0;
		this.autorotate = !!this.cfg.autorotate && !reducedMotion();

		this.projection = d3.geoOrthographic().clipAngle(90).precision(0.4);
		this.path = d3.geoPath(this.projection, this.ctx);
		this.graticule = d3.geoGraticule10();

		this.readColors();
		this.initMarkers();
		this.bindEvents();
		this.resize();

		var self = this;
		loadData(this.cfg.dataUrl)
			.then(function (data) {
				self.setData(data);
			})
			.catch(function (err) {
				if (window.console) console.warn(err);
			});

		this.tick = this.tick.bind(this);
		this.lastTime = performance.now();
		this.raf = requestAnimationFrame(this.tick);
	}

	Globe.prototype.readColors = function () {
		var cs = getComputedStyle(this.root);
		var get = function (name, fallback) {
			var v = cs.getPropertyValue(name).trim();
			return v || fallback;
		};
		this.colors = {
			ocean: get('--pwb-ocean', '#0d1b33'),
			land: get('--pwb-land', '#6f93c9'),
			graticule: get('--pwb-graticule', 'rgba(255,255,255,0.06)'),
			outline: get('--pwb-outline', 'transparent'),
		};
	};

	Globe.prototype.setData = function (data) {
		if (this.cfg.style === 'filled') {
			this.land = data;
		} else {
			// Platte lijst [lng, lat, ...] voorrekenen naar sin/cos voor snelle projectie.
			var n = data.length / 2;
			this.dots = { n: n, lng: new Float32Array(n), sinLat: new Float32Array(n), cosLat: new Float32Array(n) };
			for (var i = 0; i < n; i++) {
				var lat = data[i * 2 + 1] * RAD;
				this.dots.lng[i] = data[i * 2] * RAD;
				this.dots.sinLat[i] = Math.sin(lat);
				this.dots.cosLat[i] = Math.cos(lat);
			}
		}
		this.dirty = true;
	};

	Globe.prototype.initMarkers = function () {
		var self = this;
		this.markers = [];
		this.root.querySelectorAll('[data-pwb-marker]').forEach(function (el) {
			var m = { el: el, id: el.getAttribute('data-pwb-marker') };
			self.setMarkerCoords(m, el.getAttribute('data-lat'), el.getAttribute('data-lng'));
			self.markers.push(m);
		});
	};

	Globe.prototype.setMarkerCoords = function (m, lat, lng) {
		m.lat = parseFloat(lat);
		m.lng = parseFloat(lng);
		m.valid = isFinite(m.lat) && isFinite(m.lng);
		m.el.hidden = !m.valid;
		this.dirty = true;
	};

	Globe.prototype.bindEvents = function () {
		var self = this;
		var stage = this.stage;
		var start = null;

		stage.addEventListener('pointerdown', function (e) {
			if (e.button !== 0 || e.target.closest('[data-pwb-marker]')) return;
			self.dragging = true;
			self.anim = null;
			self.velocity = 0;
			start = { x: e.clientX, y: e.clientY, lastX: e.clientX, lastY: e.clientY, t: performance.now(), moved: false };
			stage.classList.add('is-dragging');
			try {
				stage.setPointerCapture(e.pointerId);
			} catch (err) {}
		});

		stage.addEventListener('pointermove', function (e) {
			if (!self.dragging || !start) return;
			var dx = e.clientX - start.lastX;
			var dy = e.clientY - start.lastY;
			var now = performance.now();
			// Pixels omzetten naar graden zodat het punt onder de cursor "meebeweegt".
			var k = 1 / RAD / Math.max(1, self.projection.scale());
			self.lambda += dx * k;
			self.phi = clamp(self.phi - dy * k, -MAX_TILT, MAX_TILT);
			self.velocity = (dx * k) / Math.max(1, now - start.t);
			start.lastX = e.clientX;
			start.lastY = e.clientY;
			start.t = now;
			if (Math.abs(e.clientX - start.x) + Math.abs(e.clientY - start.y) > 4) start.moved = true;
			self.dirty = true;
		});

		var end = function (e) {
			if (!self.dragging) return;
			self.dragging = false;
			stage.classList.remove('is-dragging');
			self.resumeAt = performance.now() + (self.cfg.resumeDelay || 0);
			if (start && !start.moved && e.type === 'pointerup') self.onStageClick(e);
			if (performance.now() - (start ? start.t : 0) > 80) self.velocity = 0;
			start = null;
		};
		stage.addEventListener('pointerup', end);
		stage.addEventListener('pointercancel', end);

		// Stilstaan zolang de muis op een puntje staat, zodat het makkelijk aan te klikken is.
		stage.addEventListener('pointerover', function (e) {
			if (e.pointerType === 'mouse' && e.target.closest('[data-pwb-marker]')) self.hovering = true;
		});
		stage.addEventListener('pointerout', function (e) {
			if (!e.target.closest('[data-pwb-marker]') || !self.hovering) return;
			self.hovering = false;
			self.resumeAt = Math.max(self.resumeAt, performance.now() + 400);
		});

		this.root.addEventListener('click', function (e) {
			var marker = e.target.closest('[data-pwb-marker]');
			if (marker && self.root.contains(marker)) {
				var id = marker.getAttribute('data-pwb-marker');
				if (self.active === id && self.hasPanel()) self.close();
				else self.open(id, false);
				return;
			}
			if (e.target.closest('[data-pwb-close]')) {
				self.close(true);
				return;
			}
			var step = e.target.closest('[data-pwb-step]');
			if (step) self.step(parseInt(step.getAttribute('data-pwb-step'), 10));
		});

		// Toetsenbord: een puntje dat focus krijgt draait naar voren, Escape sluit het paneel.
		this.root.addEventListener('focusin', function (e) {
			var marker = e.target.closest('[data-pwb-marker]');
			if (marker && marker.matches(':focus-visible')) {
				var m = self.findMarker(marker.getAttribute('data-pwb-marker'));
				if (m) self.rotateTo(m);
			}
		});
		this.root.addEventListener('keydown', function (e) {
			if (e.key === 'Escape' && self.active) self.close(true);
		});

		if ('ResizeObserver' in window) {
			new ResizeObserver(function () {
				self.resize();
			}).observe(stage);
		} else {
			window.addEventListener('resize', function () {
				self.resize();
			});
		}

		// Niet renderen als de wereldbol buiten beeld is.
		if ('IntersectionObserver' in window) {
			new IntersectionObserver(function (entries) {
				self.visible = entries[0].isIntersecting;
				if (self.visible) self.lastTime = performance.now();
			}).observe(this.root);
		}

		if (this.cfg.picker) this.bindPicker();
	};

	// Admin: klikken op de bol zet de coördinaten in het invoerveld, en andersom.
	Globe.prototype.bindPicker = function () {
		var self = this;
		var input = document.querySelector(this.cfg.picker);
		var error = input && input.parentNode.querySelector('.pwb-admin__error');
		var marker = this.markers[0];
		if (!input || !marker) return;

		this.pick = function (lat, lng) {
			input.value = lat.toFixed(4) + ', ' + lng.toFixed(4);
			if (error) error.hidden = true;
			self.setMarkerCoords(marker, lat, lng);
		};

		input.addEventListener('input', function () {
			var v = input.value.trim();
			var m = v.match(/^(-?\d{1,2}(?:\.\d+)?)\s*[,;\s]\s*(-?\d{1,3}(?:\.\d+)?)$/);
			var ok = m && Math.abs(+m[1]) <= 90 && Math.abs(+m[2]) <= 180;
			if (error) error.hidden = !v || !!ok;
			if (!ok) return;
			self.setMarkerCoords(marker, m[1], m[2]);
			self.rotateTo(marker);
		});
	};

	Globe.prototype.onStageClick = function (e) {
		if (!this.pick) return;
		var rect = this.canvas.getBoundingClientRect();
		var x = e.clientX - rect.left;
		var y = e.clientY - rect.top;
		var r = this.projection.scale();
		if (Math.hypot(x - this.size / 2, y - this.size / 2) > r) return;
		var coords = this.projection.invert([x, y]);
		if (coords && isFinite(coords[0])) this.pick(coords[1], ((coords[0] + 540) % 360) - 180);
	};

	Globe.prototype.hasPanel = function () {
		return !!this.root.querySelector('.pwb__panel');
	};

	Globe.prototype.findMarker = function (id) {
		for (var i = 0; i < this.markers.length; i++) if (this.markers[i].id === String(id)) return this.markers[i];
		return null;
	};

	Globe.prototype.open = function (id, focusPanel) {
		var m = this.findMarker(id);
		if (!m) return;
		this.active = m.id;

		this.markers.forEach(function (x) {
			var on = x === m;
			x.el.classList.toggle('is-active', on);
			if (x.el.hasAttribute('aria-expanded')) x.el.setAttribute('aria-expanded', on ? 'true' : 'false');
		});

		var panel = this.root.querySelector('.pwb__panel');
		if (panel) {
			var intro = panel.querySelector('[data-pwb-intro]');
			if (intro) intro.hidden = true;
			var target = null;
			panel.querySelectorAll('[data-pwb-project]').forEach(function (a) {
				var on = a.getAttribute('data-pwb-project') === m.id;
				a.hidden = !on;
				if (on) target = a;
			});
			this.root.classList.add('is-open');
			if (target) {
				// Animatie opnieuw starten bij wisselen tussen projecten.
				target.classList.remove('is-in');
				void target.offsetWidth;
				target.classList.add('is-in');
				if (focusPanel) target.focus({ preventScroll: true });
				this.scrollPanelIntoView(panel);
			}
		}

		if (this.cfg.centerOnClick) this.rotateTo(m);
		this.root.dispatchEvent(new CustomEvent('pwb:open', { detail: { id: m.id }, bubbles: true }));
	};

	Globe.prototype.close = function (restoreFocus) {
		var id = this.active;
		if (!id) return;
		this.active = null;
		this.root.classList.remove('is-open');
		this.markers.forEach(function (x) {
			x.el.classList.remove('is-active');
			if (x.el.hasAttribute('aria-expanded')) x.el.setAttribute('aria-expanded', 'false');
		});
		var panel = this.root.querySelector('.pwb__panel');
		if (panel) {
			panel.querySelectorAll('[data-pwb-project]').forEach(function (a) {
				a.hidden = true;
			});
			var intro = panel.querySelector('[data-pwb-intro]');
			if (intro) intro.hidden = false;
		}
		this.resumeAt = performance.now() + (this.cfg.resumeDelay || 0);
		if (restoreFocus) {
			var m = this.findMarker(id);
			if (m) m.el.focus({ preventScroll: true });
		}
		this.root.dispatchEvent(new CustomEvent('pwb:close', { detail: { id: id }, bubbles: true }));
	};

	Globe.prototype.step = function (dir) {
		var list = this.markers.filter(function (m) {
			return m.valid;
		});
		if (!list.length) return;
		var i = list.indexOf(this.findMarker(this.active));
		var next = list[(i + dir + list.length) % list.length];
		this.open(next.id, true);
	};

	// Op mobiel staat het paneel onder de bol: scroll het in beeld als het buiten beeld valt.
	Globe.prototype.scrollPanelIntoView = function (panel) {
		var rect = panel.getBoundingClientRect();
		var stageRect = this.stage.getBoundingClientRect();
		if (rect.top >= stageRect.bottom - 1 && rect.top > window.innerHeight * 0.75) {
			panel.scrollIntoView({ behavior: reducedMotion() ? 'auto' : 'smooth', block: 'nearest' });
		}
	};

	Globe.prototype.rotateTo = function (m) {
		if (!m.valid) return;
		var toLambda = this.lambda + angleDelta(this.lambda, -m.lng);
		var toPhi = clamp(-m.lat, -MAX_TILT + 10, MAX_TILT - 10);
		var dist = Math.abs(toLambda - this.lambda) + Math.abs(toPhi - this.phi);
		this.velocity = 0;
		this.anim = {
			start: performance.now(),
			duration: reducedMotion() ? 0 : clamp(dist * 8, 350, 1400),
			fromLambda: this.lambda,
			fromPhi: this.phi,
			toLambda: toLambda,
			toPhi: toPhi,
		};
	};

	Globe.prototype.resize = function () {
		var size = Math.round(this.stage.clientWidth);
		if (!size || size === this.size) return;
		var dpr = Math.min(window.devicePixelRatio || 1, 2);
		this.size = size;
		this.dpr = dpr;
		this.canvas.width = size * dpr;
		this.canvas.height = size * dpr;
		this.canvas.style.width = size + 'px';
		this.canvas.style.height = size + 'px';
		this.projection.scale(size / 2 - 1).translate([size / 2, size / 2]);
		this.dirty = true;
	};

	Globe.prototype.shouldAutoRotate = function (now) {
		if (!this.autorotate || this.dragging || this.hovering || this.anim || now < this.resumeAt) return false;
		if (this.active && this.cfg.pauseWhenOpen) return false;
		return true;
	};

	Globe.prototype.tick = function (now) {
		// Element verwijderd (bijv. opnieuw gerenderd in de Bricks-builder): stoppen.
		if (!this.root.isConnected) return;
		this.raf = requestAnimationFrame(this.tick);
		var dt = Math.min(64, now - this.lastTime);
		this.lastTime = now;
		if (!this.visible || !this.size) return;

		if (this.anim) {
			var a = this.anim;
			var t = a.duration ? clamp((now - a.start) / a.duration, 0, 1) : 1;
			var e = easeInOut(t);
			this.lambda = a.fromLambda + (a.toLambda - a.fromLambda) * e;
			this.phi = a.fromPhi + (a.toPhi - a.fromPhi) * e;
			if (t >= 1) {
				this.anim = null;
				this.resumeAt = now + (this.cfg.resumeDelay || 0);
			}
			this.dirty = true;
		} else if (!this.dragging && Math.abs(this.velocity) > 0.0005) {
			// Uitdraaien na loslaten.
			this.lambda += this.velocity * dt;
			this.velocity *= Math.pow(0.94, dt / 16);
			this.resumeAt = now + (this.cfg.resumeDelay || 0);
			this.dirty = true;
		} else if (this.shouldAutoRotate(now)) {
			this.lambda += (this.cfg.speed || 0) * (dt / 1000);
			this.dirty = true;
		}

		if (this.dirty) {
			this.lambda = ((this.lambda % 360) + 360) % 360;
			this.draw();
			this.dirty = false;
		}
	};

	Globe.prototype.draw = function () {
		var ctx = this.ctx;
		var size = this.size;
		var r = this.projection.scale();
		var cx = size / 2;
		var cy = size / 2;
		var c = this.colors;

		this.projection.rotate([this.lambda, this.phi]);
		ctx.setTransform(this.dpr, 0, 0, this.dpr, 0, 0);
		ctx.clearRect(0, 0, size, size);

		// Zee.
		ctx.beginPath();
		this.path({ type: 'Sphere' });
		ctx.fillStyle = c.ocean;
		ctx.fill();

		if (this.cfg.graticule) {
			ctx.beginPath();
			this.path(this.graticule);
			ctx.lineWidth = 0.6;
			ctx.strokeStyle = c.graticule;
			ctx.stroke();
		}

		// Midden van de bol, voor de zichtbaarheidstest van stippen en puntjes.
		var lng0 = -this.lambda * RAD;
		var lat0 = -this.phi * RAD;
		var sinLat0 = Math.sin(lat0);
		var cosLat0 = Math.cos(lat0);

		if (this.land) {
			ctx.beginPath();
			this.path(this.land);
			ctx.fillStyle = c.land;
			ctx.fill();
		} else if (this.dots) {
			this.drawDots(ctx, r, cx, cy, lng0, sinLat0, cosLat0);
		}

		if (this.cfg.shading) {
			var g = ctx.createRadialGradient(cx - r * 0.35, cy - r * 0.4, r * 0.1, cx, cy, r);
			g.addColorStop(0, 'rgba(255,255,255,0.10)');
			g.addColorStop(0.55, 'rgba(255,255,255,0)');
			g.addColorStop(1, 'rgba(0,0,0,0.28)');
			ctx.beginPath();
			this.path({ type: 'Sphere' });
			ctx.fillStyle = g;
			ctx.fill();
		}

		ctx.beginPath();
		this.path({ type: 'Sphere' });
		ctx.lineWidth = 1;
		ctx.strokeStyle = c.outline;
		ctx.stroke();

		this.positionMarkers(r, cx, cy, lng0, sinLat0, cosLat0);
	};

	Globe.prototype.drawDots = function (ctx, r, cx, cy, lng0, sinLat0, cosLat0) {
		var d = this.dots;
		var base = Math.max(0.8, r / 190);
		// Drie helderheidsniveaus: stippen aan de rand zijn kleiner en vager (diepte-effect).
		var buckets = [[], [], []];
		for (var i = 0; i < d.n; i++) {
			var dl = d.lng[i] - lng0;
			var cosDl = Math.cos(dl);
			var cosC = sinLat0 * d.sinLat[i] + cosLat0 * d.cosLat[i] * cosDl;
			if (cosC <= 0.02) continue;
			var x = cx + r * d.cosLat[i] * Math.sin(dl);
			var y = cy - r * (cosLat0 * d.sinLat[i] - sinLat0 * d.cosLat[i] * cosDl);
			buckets[cosC > 0.6 ? 2 : cosC > 0.25 ? 1 : 0].push(x, y, base * (0.55 + 0.45 * cosC));
		}
		ctx.fillStyle = this.colors.land;
		var alphas = [0.35, 0.65, 1];
		for (var b = 0; b < 3; b++) {
			var list = buckets[b];
			ctx.globalAlpha = alphas[b];
			ctx.beginPath();
			for (var j = 0; j < list.length; j += 3) {
				ctx.moveTo(list[j] + list[j + 2], list[j + 1]);
				ctx.arc(list[j], list[j + 1], list[j + 2], 0, 2 * Math.PI);
			}
			ctx.fill();
		}
		ctx.globalAlpha = 1;
	};

	Globe.prototype.positionMarkers = function (r, cx, cy, lng0, sinLat0, cosLat0) {
		for (var i = 0; i < this.markers.length; i++) {
			var m = this.markers[i];
			if (!m.valid) continue;
			var lat = m.lat * RAD;
			var dl = m.lng * RAD - lng0;
			var sinLat = Math.sin(lat);
			var cosLat = Math.cos(lat);
			var cosDl = Math.cos(dl);
			var cosC = sinLat0 * sinLat + cosLat0 * cosLat * cosDl;
			var x = cx + r * cosLat * Math.sin(dl);
			var y = cy - r * (cosLat0 * sinLat - sinLat0 * cosLat * cosDl);
			var behind = cosC < 0.05;
			m.el.style.transform = 'translate(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px)';
			m.el.style.opacity = behind ? 0 : Math.min(1, cosC * 4).toFixed(2);
			m.el.style.zIndex = Math.max(1, Math.round(cosC * 100));
			if (m.behind !== behind) {
				m.behind = behind;
				m.el.classList.toggle('is-behind', behind);
			}
		}
	};

	function init(scope) {
		if (typeof d3 === 'undefined' || !d3.geoOrthographic) return;
		(scope || document).querySelectorAll('.pwb[data-pwb]').forEach(function (el) {
			if (el.__pwb) return;
			el.__pwb = new Globe(el);
		});
	}

	// Bricks roept dit aan na het (opnieuw) renderen van het element in de builder.
	window.pwbInit = function () {
		init(document);
	};

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', window.pwbInit);
	else window.pwbInit();
})();
