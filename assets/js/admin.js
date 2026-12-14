/**
 * MCP Tools for Elementor — Admin Settings Scripts
 *
 * @package ELPHMCP
 * @since   1.0.0
 */

(function () {
	'use strict';

	/**
	 * Tools tab: bulk toggles, collapsible sections, search and the save bar.
	 *
	 * The markup's default state (defaultChecked / defaultValue) is the saved
	 * state, so "unsaved" is always a comparison against it. The search only
	 * hides rows with CSS: every checkbox stays in the form and is submitted.
	 */
	function initToolsForm() {
		var form = document.getElementById( 'elementor-mcp-tools-form' );
		if ( ! form ) {
			return;
		}
		form.classList.add( 'has-js' );

		// Bulk actions touch the per-tool checkboxes only, never the mode cards
		// that share this form. While a search is active they are limited to the
		// rows on screen, so nothing changes out of sight.
		function setAll( scope, checked ) {
			scope.querySelectorAll( '.elementor-mcp-tool-card:not(.is-filtered-out) input[type="checkbox"]' ).forEach( function ( cb ) {
				if ( ! cb.disabled ) {
					cb.checked = checked;
				}
			} );
			updateToolsForm( form );
		}
		function onClick( scope, selector, fn ) {
			var el = scope.querySelector( selector );
			if ( el ) {
				el.addEventListener( 'click', fn );
			}
		}

		onClick( form, '.elementor-mcp-enable-all', function () { setAll( form, true ); } );
		onClick( form, '.elementor-mcp-disable-all', function () { setAll( form, false ); } );

		var COLLAPSE_KEY = 'elphmcpToolsCollapsed:';
		form.querySelectorAll( '.elementor-mcp-category' ).forEach( function ( cat ) {
			onClick( cat, '.elementor-mcp-cat-enable-all', function () { setAll( cat, true ); } );
			onClick( cat, '.elementor-mcp-cat-disable-all', function () { setAll( cat, false ); } );

			// Collapse/expand the section, persisting state per category.
			var toggle = cat.querySelector( '.elementor-mcp-category-toggle' );
			if ( toggle ) {
				var key = COLLAPSE_KEY + ( cat.getAttribute( 'data-category' ) || '' );
				var stored = null;
				try {
					stored = window.localStorage.getItem( key );
				} catch ( e ) {}
				if ( '1' === stored ) {
					cat.classList.add( 'is-collapsed' );
					toggle.setAttribute( 'aria-expanded', 'false' );
				}
				toggle.addEventListener( 'click', function () {
					var collapsed = cat.classList.toggle( 'is-collapsed' );
					toggle.setAttribute( 'aria-expanded', collapsed ? 'false' : 'true' );
					try {
						window.localStorage.setItem( key, collapsed ? '1' : '0' );
					} catch ( e ) {}
				} );
			}
		} );

		onClick( form, '.elph-discard', function () {
			trackedFields( form ).forEach( function ( field ) {
				if ( 'checkbox' === field.type ) {
					field.checked = field.defaultChecked;
				} else {
					field.value = field.defaultValue;
				}
			} );
			updateToolsForm( form );
			// Discard disables itself; keep keyboard focus nearby.
			var save = form.querySelector( '.elph-savebar [type="submit"]' );
			if ( save ) {
				save.focus();
			}
		} );

		initToolSearch( form );

		form.addEventListener( 'change', function () { updateToolsForm( form ); } );
		form.addEventListener( 'input', function () { updateToolsForm( form ); } );
		// Browsers may restore edited values on reload or back navigation.
		window.addEventListener( 'pageshow', function () { updateToolsForm( form ); } );
		updateToolsForm( form );
	}

	/**
	 * Fields that count as settings. The search box has no name, and fields that
	 * are disabled (unavailable tools) cannot be edited.
	 *
	 * @param {HTMLElement} form The tools form.
	 * @return {HTMLElement[]}
	 */
	function trackedFields( form ) {
		return Array.prototype.filter.call(
			form.querySelectorAll( 'input[type="checkbox"], input[type="text"]' ),
			function ( field ) { return field.name && ! field.disabled; }
		);
	}

	/**
	 * Client-side filter over every platform, by slug, label and description.
	 *
	 * @param {HTMLElement} form The tools form.
	 */
	function initToolSearch( form ) {
		var search = form.querySelector( '.elph-tools-search' );
		if ( ! search ) {
			return;
		}
		var status = form.querySelector( '.elph-search-status' );
		var empty = form.querySelector( '.elph-search-empty' );

		function normalize( text ) {
			return text.toLowerCase().normalize( 'NFD' ).replace( /[̀-ͯ]/g, '' );
		}
		var rows = Array.prototype.map.call( form.querySelectorAll( '.elementor-mcp-tool-card' ), function ( row ) {
			return { el: row, text: normalize( row.getAttribute( 'data-search' ) || '' ) };
		} );
		var sections = form.querySelectorAll( '.elementor-mcp-category, .elementor-mcp-plugin-group, .elementor-mcp-tabpanel' );

		function apply() {
			// Clients show tools as "elphmcp-<name>"; accept that form too.
			var terms = normalize( search.value ).replace( /elphmcp-/g, 'elphmcp/' ).split( /\s+/ ).filter( Boolean );
			var active = terms.length > 0;
			var found = 0;

			rows.forEach( function ( row ) {
				var match = terms.every( function ( term ) { return row.text.indexOf( term ) !== -1; } );
				row.el.classList.toggle( 'is-filtered-out', ! match );
				if ( match ) {
					found++;
				}
			} );
			sections.forEach( function ( section ) {
				section.classList.toggle( 'is-filtered-out', active && ! section.querySelector( '.elementor-mcp-tool-card:not(.is-filtered-out)' ) );
			} );

			// Results show expanded whatever the section's remembered state.
			form.classList.toggle( 'is-searching', active );
			form.querySelectorAll( '.elementor-mcp-category-toggle' ).forEach( function ( toggle ) {
				var collapsed = toggle.closest( '.elementor-mcp-category' ).classList.contains( 'is-collapsed' );
				toggle.disabled = active;
				toggle.setAttribute( 'aria-expanded', active || ! collapsed ? 'true' : 'false' );
			} );

			empty.hidden = ! active || found > 0;
			status.textContent = active && found > 0 ? countText( status, found ) : '';
		}

		function clear() {
			search.value = '';
			apply();
		}

		search.addEventListener( 'input', apply );
		search.addEventListener( 'keydown', function ( e ) {
			if ( 'Enter' === e.key ) {
				e.preventDefault(); // Enter here must not submit the settings form.
			} else if ( 'Escape' === e.key && search.value ) {
				e.preventDefault();
				clear();
			}
		} );
		form.querySelector( '.elph-search-clear' ).addEventListener( 'click', function () {
			clear();
			search.focus();
		} );
		// Results span every platform, so picking a platform leaves the search.
		form.querySelectorAll( '.elementor-mcp-subtab' ).forEach( function ( tab ) {
			tab.addEventListener( 'click', clear );
		} );
		window.addEventListener( 'pageshow', apply );
	}

	/**
	 * Pick the localized none/one/many text an element carries in data attributes.
	 *
	 * @param {HTMLElement} el    Element with data-none, data-one and data-many.
	 * @param {number}      count Number to describe.
	 * @return {string}
	 */
	function countText( el, count ) {
		var text = el.getAttribute( 0 === count ? 'data-none' : ( 1 === count ? 'data-one' : 'data-many' ) ) || '';
		return text.replace( '%d', count );
	}

	/**
	 * Refresh everything derived from the form: row state, counts, save bar.
	 *
	 * @param {HTMLElement} form The tools form.
	 */
	function updateToolsForm( form ) {
		form.querySelectorAll( '.elementor-mcp-tool-card' ).forEach( function ( card ) {
			var cb = card.querySelector( 'input[type="checkbox"]' );
			card.classList.toggle( 'is-enabled', cb.checked );
			card.classList.toggle( 'is-disabled', ! cb.checked );
		} );
		updateToolCounts( form );

		var changes = trackedFields( form ).filter( function ( field ) {
			return 'checkbox' === field.type ? field.checked !== field.defaultChecked : field.value !== field.defaultValue;
		} ).length;
		var label = form.querySelector( '.elph-unsaved' );
		var text = countText( label, changes );
		if ( label.textContent !== text ) {
			label.textContent = text; // Live region: write only when it changes.
		}
		form.querySelector( '.elph-savebar' ).classList.toggle( 'has-changes', changes > 0 );
		form.querySelector( '.elph-discard' ).disabled = 0 === changes;
	}

	/**
	 * Recompute the enabled counts from the live checkbox state.
	 *
	 * @param {HTMLElement} form The tools form.
	 */
	function updateToolCounts( form ) {
		function show( holder, scope ) {
			var el = holder && holder.querySelector( '.elph-on' );
			if ( el && scope ) {
				el.textContent = scope.querySelectorAll( '.elementor-mcp-tool-card input[type="checkbox"]:checked' ).length;
			}
		}
		form.querySelectorAll( '.elementor-mcp-category' ).forEach( function ( cat ) {
			show( cat.querySelector( '.elementor-mcp-category-count' ), cat );
		} );
		form.querySelectorAll( '.elementor-mcp-plugin-group' ).forEach( function ( grp ) {
			show( grp.querySelector( '.elementor-mcp-plugin-group-count' ), grp );
		} );
		form.querySelectorAll( '.elementor-mcp-subtab' ).forEach( function ( tab ) {
			show( tab, document.getElementById( tab.getAttribute( 'aria-controls' ) ) );
		} );

		// The total leaves out platforms that are not active, so start from the
		// saved figure and apply the edits instead of counting every checkbox.
		var total = form.querySelector( '.elementor-mcp-tools-summary .elph-on' );
		if ( total ) {
			var delta = 0;
			form.querySelectorAll( '.elementor-mcp-tool-card input[type="checkbox"]:not(:disabled)' ).forEach( function ( cb ) {
				delta += Number( cb.checked ) - Number( cb.defaultChecked );
			} );
			total.textContent = Number( total.getAttribute( 'data-saved' ) ) + delta;
		}
	}

	// Tools-page platform sub-tabs (Elementor / WordPress). Presentation only —
	// hidden panels keep their checkboxes in the form, so switching tabs never
	// affects what gets saved.
	( function initToolSubtabs() {
		var tabs = document.querySelectorAll( '.elementor-mcp-subtab' );
		var panels = document.querySelectorAll( '.elementor-mcp-tabpanel' );
		if ( ! tabs.length || ! panels.length ) {
			return;
		}
		// Per-page storage key so different sub-tab groups (Tools vs Connection)
		// don't overwrite each other's remembered tab. Falls back to the legacy
		// key when the tablist doesn't declare one.
		var tablist = document.querySelector( '.elementor-mcp-subtabs' );
		var STORAGE_KEY = ( tablist && tablist.getAttribute( 'data-subtab-key' ) ) || 'elphmcpToolsActiveTab';

		function activate( tabId ) {
			var matched = false;
			panels.forEach( function ( panel ) {
				var on = panel.getAttribute( 'data-tab' ) === tabId;
				panel.classList.toggle( 'is-active', on );
				if ( on ) { matched = true; }
			} );
			if ( ! matched ) {
				return; // unknown stored id (e.g. a removed tab) — leave server default.
			}
			tabs.forEach( function ( tab ) {
				var on = tab.getAttribute( 'data-tab' ) === tabId;
				tab.classList.toggle( 'is-active', on );
				tab.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			} );
			// Per-panel header actions (e.g. a Save button in the sub-tab row that
			// submits the active panel's form). Only the matching one is shown.
			document.querySelectorAll( '[data-save-for]' ).forEach( function ( el ) {
				el.hidden = el.getAttribute( 'data-save-for' ) !== tabId;
			} );
			try { window.localStorage.setItem( STORAGE_KEY, tabId ); } catch ( e ) {}
		}

		tabs.forEach( function ( tab ) {
			tab.addEventListener( 'click', function () {
				activate( tab.getAttribute( 'data-tab' ) );
			} );
		} );

		// Restore the last-used tab (falls back to the server-rendered active one).
		var stored = null;
		try { stored = window.localStorage.getItem( STORAGE_KEY ); } catch ( e ) {}
		if ( stored ) {
			activate( stored );
		}
	} )();

	/**
	 * Populate a code block and its hidden copy source.
	 *
	 * @param {string} codeId  The ID of the <code> element.
	 * @param {string} copyId  The ID of the <textarea> copy source.
	 * @param {string} json    The JSON string to display.
	 */
	function setConfigBlock( codeId, copyId, json ) {
		var codeEl = document.getElementById( codeId );
		var copyEl = document.getElementById( copyId );
		if ( codeEl ) {
			codeEl.textContent = json;
		}
		if ( copyEl ) {
			copyEl.value = json;
		}
	}

	/**
	 * Connection tab — Generate credentials and populate all HTTP config blocks.
	 */
	function initBase64Generator() {
		var generateBtn = document.getElementById( 'elementor-mcp-generate-b64' );
		if ( ! generateBtn ) {
			return;
		}

		// Endpoint is available without generating credentials (OAuth mode needs it).
		if ( typeof elphmcpToolsAdmin !== 'undefined' && elphmcpToolsAdmin.mcpEndpoint && ! window.elphmcpConn ) {
			window.elphmcpConn = { endpoint: elphmcpToolsAdmin.mcpEndpoint, siteUrl: elphmcpToolsAdmin.siteUrl || '' };
		}

		// Authentication-method chooser: toggle the flow + re-render the selected
		// client for the chosen method (OAuth = sign-in, app-password = configs).
		var authRadios = document.querySelectorAll( 'input[name="elphmcp_auth_method"]' );
		function elphmcpApplyAuthMethod() {
			document.body.setAttribute( 'data-elphmcp-auth', elphmcpAuthMethod() );
			var sel = document.querySelector( '.elementor-mcp-client-card.is-selected' );
			if ( sel ) { elphmcpSelectClient( sel.getAttribute( 'data-client' ) ); }
		}
		for ( var ai = 0; ai < authRadios.length; ai++ ) {
			authRadios[ ai ].addEventListener( 'change', elphmcpApplyAuthMethod );
		}
		document.body.setAttribute( 'data-elphmcp-auth', elphmcpAuthMethod() );

		// The client picker is always visible now; auto-select so steps show.
		var picker = document.getElementById( 'elementor-mcp-client-picker' );
		if ( picker ) {
			var savedClient = window.localStorage.getItem( 'elphmcpConnClient' );
			var firstCard = document.querySelector( '.elementor-mcp-client-card' );
			var pick = savedClient || ( firstCard ? firstCard.getAttribute( 'data-client' ) : '' );
			// A remembered client may no longer exist; fall back to the first one.
			if ( pick && ! elphmcpClientById( pick ) && firstCard ) { pick = firstCard.getAttribute( 'data-client' ); }
			if ( pick ) { elphmcpSelectClient( pick ); }
		}

		// The previews show the selected account, so refresh them when it changes.
		var accountEl = document.getElementById( 'elementor-mcp-b64-username' );
		if ( accountEl ) { accountEl.addEventListener( 'change', elphmcpApplyAuthMethod ); }

		// The Basic Authorization header from the last generated credentials,
		// used by the auth self-test (#41).
		var elphmcpAuthHeader = '';

		// Connection auth self-test (#41): proves whether the Authorization
		// header actually reaches WordPress. Servers like Plesk/Apache/IIS often
		// strip it, which is the usual cause of the MCP "initialize: Unauthorized"
		// error. credentials:'omit' ensures ONLY the Authorization header
		// authenticates (not the admin login cookie), so a 401 here is a true
		// Basic-auth failure, not a false pass.
		var authBtn = document.getElementById( 'elementor-mcp-authtest-btn' );
		if ( authBtn ) {
			authBtn.addEventListener( 'click', function () {
				if ( ! elphmcpAuthHeader || typeof elphmcpToolsAdmin === 'undefined' || ! elphmcpToolsAdmin.restMeUrl ) {
					return;
				}
				var statusEl = document.getElementById( 'elementor-mcp-authtest-status' );
				var fixEl = document.getElementById( 'elementor-mcp-authtest-fix' );
				if ( statusEl ) {
					statusEl.hidden = false;
					statusEl.className = 'elph-note';
					statusEl.textContent = elphmcpToolsAdmin.authTesting || 'Testing…';
				}
				if ( fixEl ) {
					fixEl.hidden = true;
				}
				authBtn.disabled = true;

				/* global fetch */
				// With plain permalinks the REST URL already has a query string.
				fetch( elphmcpToolsAdmin.restMeUrl + ( elphmcpToolsAdmin.restMeUrl.indexOf( '?' ) === -1 ? '?' : '&' ) + '_=' + ( new Date() ).getTime(), {
					method: 'GET',
					credentials: 'omit',
					headers: { Authorization: elphmcpAuthHeader }
				} ).then( function ( response ) {
					authBtn.disabled = false;
					if ( ! statusEl ) {
						return;
					}
					if ( response.ok ) {
						statusEl.className = 'elph-note elph-note--ok';
						statusEl.textContent = elphmcpToolsAdmin.authOk || 'Authentication works.';
						if ( fixEl ) {
							fixEl.hidden = true;
						}
					} else {
						statusEl.className = 'elph-note elph-note--error';
						statusEl.textContent = ( elphmcpToolsAdmin.authFail || 'Authentication failed (HTTP %d).' ).replace( '%d', response.status );
						if ( fixEl ) {
							fixEl.hidden = false;
						}
					}
				} ).catch( function () {
					authBtn.disabled = false;
					if ( statusEl ) {
						statusEl.className = 'elph-note elph-note--error';
						statusEl.textContent = elphmcpToolsAdmin.authError || 'Could not reach the REST API.';
					}
					if ( fixEl ) {
						fixEl.hidden = false;
					}
				} );
			} );
		}

		generateBtn.addEventListener( 'click', function () {
			var usernameEl = document.getElementById( 'elementor-mcp-b64-username' );
			if ( ! usernameEl || ! usernameEl.value ) {
				setCredStatus( elphmcpT( 'noAccount' ), true );
				return;
			}

			var selectedOption = usernameEl.options[ usernameEl.selectedIndex ];
			var selectedLogin = selectedOption ? ( selectedOption.getAttribute( 'data-login' ) || '' ) : '';
			var manualEl = document.getElementById( 'elementor-mcp-b64-app-password' );
			var manualPassword = manualEl ? manualEl.value.trim() : '';

			// If an existing password is supplied, use it directly and skip creation.
			if ( manualPassword ) {
				setCredStatus( '', false );
				var generatedRow = document.getElementById( 'elementor-mcp-generated-pw-row' );
				if ( generatedRow ) { generatedRow.hidden = true; }
				renderConfigs( selectedLogin, manualPassword );
				return;
			}

			if ( typeof elphmcpToolsAdmin === 'undefined' || ! elphmcpToolsAdmin.ajaxUrl || ! elphmcpToolsAdmin.createPwNonce ) {
				setCredStatus( elphmcpT( 'noAjax' ), true );
				return;
			}

			var origLabel = generateBtn.textContent;
			generateBtn.disabled = true;
			generateBtn.textContent = elphmcpToolsAdmin.generating || 'Generating…';
			setCredStatus( '', false );

			var payload = new FormData();
			payload.append( 'action', 'elphmcp_create_app_password' );
			payload.append( 'nonce', elphmcpToolsAdmin.createPwNonce );
			payload.append( 'user_id', usernameEl.value );

			/* global fetch */
			fetch( elphmcpToolsAdmin.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: payload
			} ).then( function ( response ) {
				return response.json();
			} ).then( function ( result ) {
				generateBtn.disabled = false;
				generateBtn.textContent = origLabel;

				if ( ! result || ! result.success || ! result.data || ! result.data.password ) {
					var message = ( result && result.data && result.data.message ) ? result.data.message : elphmcpT( 'createFailed' );
					setCredStatus( message, true );
					return;
				}

				setCredStatus( elphmcpToolsAdmin.pwCreated || 'Application password created — save it below, it is shown only once.', false );
				renderGeneratedPassword( result.data.password );
				renderConfigs( result.data.username, result.data.password );
			} ).catch( function () {
				generateBtn.disabled = false;
				generateBtn.textContent = origLabel;
				setCredStatus( elphmcpT( 'networkError' ), true );
			} );
		} );

		/**
		 * Shows an inline status message under the credential form.
		 *
		 * @param {string}  message  Message text ('' hides it).
		 * @param {boolean} isError  Whether to style it as an error.
		 */
		function setCredStatus( message, isError ) {
			var statusEl = document.getElementById( 'elementor-mcp-cred-status' );
			if ( ! statusEl ) {
				return;
			}
			statusEl.hidden = ! message;
			statusEl.textContent = message || '';
			statusEl.className = 'elph-note ' + ( isError ? 'elph-note--error' : 'elph-note--ok' );
		}

		/**
		 * Reveals and fills the generated application password field.
		 *
		 * @param {string} password  The newly created application password.
		 */
		function renderGeneratedPassword( password ) {
			var row = document.getElementById( 'elementor-mcp-generated-pw-row' );
			var code = document.getElementById( 'elementor-mcp-generated-pw' );
			var copy = document.getElementById( 'elementor-mcp-generated-pw-copy' );
			if ( row && code && copy ) {
				row.hidden = false;
				code.textContent = password;
				copy.value = password;
			}
		}

		/**
		 * Builds every client config block from a username + application password.
		 *
		 * @param {string} rawUsername     WordPress username.
		 * @param {string} rawAppPassword  Application password.
		 */
		function renderConfigs( rawUsername, rawAppPassword ) {
			var headerValue = 'Basic ' + btoa( rawUsername + ':' + rawAppPassword );

			// Show the result row.
			var resultRow = document.getElementById( 'elementor-mcp-b64-result-row' );
			var resultCode = document.getElementById( 'elementor-mcp-b64-result' );
			var resultCopy = document.getElementById( 'elementor-mcp-b64-result-copy' );

			if ( resultRow && resultCode && resultCopy ) {
				resultRow.hidden = false;
				resultCode.textContent = headerValue;
				resultCopy.value = headerValue;
			}

			// Arm the auth self-test (#41) with these credentials.
			elphmcpAuthHeader = headerValue;
			if ( authBtn ) {
				authBtn.disabled = false;
			}
			// A previous test result says nothing about these new credentials.
			[ 'elementor-mcp-authtest-status', 'elementor-mcp-authtest-fix' ].forEach( function ( id ) {
				var el = document.getElementById( id );
				if ( el ) { el.hidden = true; }
			} );

			if ( typeof elphmcpToolsAdmin === 'undefined' || ! elphmcpToolsAdmin.mcpEndpoint ) {
				return;
			}

			// Stash for the client picker (step 3).
			window.elphmcpConn = {
				endpoint: elphmcpToolsAdmin.mcpEndpoint,
				siteUrl: elphmcpToolsAdmin.siteUrl || '',
				username: rawUsername,
				appPassword: rawAppPassword,
				userId: ( document.getElementById( 'elementor-mcp-b64-username' ) || {} ).value || '',
				b64: btoa( rawUsername + ':' + rawAppPassword )
			};
			// Re-select a remembered client if any.
			var saved = window.localStorage.getItem( 'elphmcpConnClient' );
			if ( saved ) { elphmcpSelectClient( saved ); }
		}
	}

	/**
	 * Copy text to clipboard with fallback for non-HTTPS contexts.
	 *
	 * @param {string} text The text to copy.
	 * @returns {Promise} Resolves when copied.
	 */
	function copyToClipboard( text ) {
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			return navigator.clipboard.writeText( text );
		}

		// Fallback for HTTP (non-secure) contexts.
		return new Promise( function ( resolve ) {
			var textarea = document.createElement( 'textarea' );
			textarea.value = text;
			textarea.style.position = 'fixed';
			textarea.style.opacity = '0';
			document.body.appendChild( textarea );
			textarea.select();
			document.execCommand( 'copy' );
			document.body.removeChild( textarea );
			resolve();
		} );
	}

	/**
	 * Copy-to-clipboard buttons (Connection tab + every prompt card).
	 *
	 * Single delegated listener on document — avoids attaching 50+ listeners on the
	 * Prompts page, which used to slow first paint and inflate memory.
	 */
	function initCopyButtons() {
		document.addEventListener( 'click', function ( e ) {
			var btn = e.target.closest( '.elementor-mcp-copy-btn, .elph-copy-btn' );
			if ( ! btn ) {
				return;
			}
			var targetId = btn.getAttribute( 'data-target' );
			var source = targetId ? document.getElementById( targetId ) : null;
			if ( ! source ) {
				return;
			}

			var copiedText = ( typeof elphmcpToolsAdmin !== 'undefined' && elphmcpToolsAdmin.copied ) ? elphmcpToolsAdmin.copied : 'Copied!';

			// Form fields carry the text in .value; static snippets are plain <pre>.
			var text = 'value' in source ? source.value : source.textContent;
			copyToClipboard( text ).then( function () {
				// Keep the first label: a second click within 2s must not store "Copied!".
				if ( ! btn._elphmcpLabel ) { btn._elphmcpLabel = btn.textContent; }
				btn.textContent = copiedText;
				clearTimeout( btn._elphmcpTimer );
				btn._elphmcpTimer = setTimeout( function () {
					btn.textContent = btn._elphmcpLabel;
					btn._elphmcpLabel = '';
				}, 2000 );
			} );

			// Best-effort usage ping for premium (website-fetched) prompts only.
			trackProPromptCopy( btn.closest( '.elementor-mcp-pro-prompt-card' ) );
		} );
	}

	/**
	 * Fire a fire-and-forget "prompt copied" event for a Pro prompt card.
	 * No-ops for free/bundled prompts (no card / no slug) or missing nonce.
	 */
	function trackProPromptCopy( card ) {
		if ( ! card || typeof elphmcpToolsAdmin === 'undefined' || ! elphmcpToolsAdmin.trackPromptNonce ) {
			return;
		}
		var slug = card.getAttribute( 'data-prompt-slug' );
		var category = card.getAttribute( 'data-category' );
		if ( ! slug || ! category ) {
			return;
		}
		var body = new FormData();
		body.append( 'action', 'elphmcp_track_prompt_copy' );
		body.append( 'nonce', elphmcpToolsAdmin.trackPromptNonce );
		body.append( 'prompt_slug', slug );
		body.append( 'category_slug', category );
		fetch( elphmcpToolsAdmin.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } ).catch( function () {} );
	}

	/**
	 * Reusable, filter-aware client-side pagination for a card grid.
	 *
	 * Owns BOTH the category filter pills and the pager, so the two stay in
	 * sync: changing the filter recomputes the matching set and resets to page
	 * one. Only the cards on the current page are shown; the rest are
	 * display:none, which keeps the DOM light and the page responsive even with
	 * 50+ cards. Safe to call on any page — it no-ops when the grid is absent.
	 *
	 * @param {Object} opts
	 * @param {string} opts.gridSelector   Selector for the grid container.
	 * @param {string} opts.cardSelector   Selector for cards within the grid.
	 * @param {string} [opts.filterSelector] Selector for the filter-pill bar.
	 * @param {number} [opts.pageSize]      Cards per page (default 12).
	 * @param {string} [opts.label]         Noun for the status line (e.g. 'prompts').
	 */
	function initGridPagination( opts ) {
		var grid = document.querySelector( opts.gridSelector );
		if ( ! grid ) {
			return;
		}
		var cards = Array.prototype.slice.call( grid.querySelectorAll( opts.cardSelector ) );
		if ( ! cards.length ) {
			return;
		}

		var pageSize = opts.pageSize || 12;
		var label = opts.label || 'items';
		var filterBar = opts.filterSelector ? document.querySelector( opts.filterSelector ) : null;
		var activeCategory = 'all';
		var currentPage = 1;

		// Pager container lives directly after the grid.
		var pager = document.createElement( 'nav' );
		pager.className = 'elementor-mcp-pager';
		pager.setAttribute( 'elphmcp-label', 'Pagination' );
		grid.parentNode.insertBefore( pager, grid.nextSibling );

		function matching() {
			return cards.filter( function ( card ) {
				return 'all' === activeCategory || card.getAttribute( 'data-category' ) === activeCategory;
			} );
		}

		function makeBtn( text, page, opt ) {
			opt = opt || {};
			var btn = document.createElement( 'button' );
			btn.type = 'button';
			btn.className = 'elementor-mcp-pager-btn' + ( opt.current ? ' is-current' : '' );
			btn.textContent = text;
			if ( opt.disabled ) {
				btn.disabled = true;
			}
			if ( opt.current ) {
				btn.setAttribute( 'elphmcp-current', 'page' );
			}
			if ( opt.elphmcpLabel ) {
				btn.setAttribute( 'elphmcp-label', opt.elphmcpLabel );
			}
			if ( ! opt.disabled && ! opt.current ) {
				btn.addEventListener( 'click', function () {
					currentPage = page;
					render();
				} );
			}
			return btn;
		}

		// Windowed page list with ellipses: 1 … 4 5 [6] 7 8 … 20.
		function pageList( total ) {
			var pages = [];
			var add = function ( p ) { if ( pages.indexOf( p ) === -1 ) { pages.push( p ); } };
			add( 1 );
			add( total );
			for ( var p = currentPage - 1; p <= currentPage + 1; p++ ) {
				if ( p >= 1 && p <= total ) {
					add( p );
				}
			}
			pages.sort( function ( a, b ) { return a - b; } );
			var withGaps = [];
			for ( var i = 0; i < pages.length; i++ ) {
				if ( i > 0 && pages[ i ] - pages[ i - 1 ] > 1 ) {
					withGaps.push( '…' );
				}
				withGaps.push( pages[ i ] );
			}
			return withGaps;
		}

		function render() {
			var list = matching();
			var totalPages = Math.max( 1, Math.ceil( list.length / pageSize ) );
			if ( currentPage > totalPages ) {
				currentPage = totalPages;
			}
			var start = ( currentPage - 1 ) * pageSize;
			var end = start + pageSize;

			cards.forEach( function ( card ) { card.style.display = 'none'; } );
			list.slice( start, end ).forEach( function ( card ) { card.style.display = ''; } );

			pager.innerHTML = '';
			if ( totalPages <= 1 ) {
				return;
			}

			pager.appendChild( makeBtn( '‹', currentPage - 1, {
				disabled: currentPage === 1,
				elphmcpLabel: 'Previous page'
			} ) );

			pageList( totalPages ).forEach( function ( item ) {
				if ( '…' === item ) {
					var span = document.createElement( 'span' );
					span.className = 'elementor-mcp-pager-ellipsis';
					span.textContent = '…';
					pager.appendChild( span );
				} else {
					pager.appendChild( makeBtn( String( item ), item, {
						current: item === currentPage,
						elphmcpLabel: 'Page ' + item
					} ) );
				}
			} );

			pager.appendChild( makeBtn( '›', currentPage + 1, {
				disabled: currentPage === totalPages,
				elphmcpLabel: 'Next page'
			} ) );

			var status = document.createElement( 'p' );
			status.className = 'elementor-mcp-pager-status';
			status.textContent = 'Showing ' + ( start + 1 ) + '–' + Math.min( end, list.length ) +
				' of ' + list.length + ' ' + label;
			pager.appendChild( status );
		}

		// Own the category filter pills (active state + reset to page 1).
		if ( filterBar ) {
			filterBar.addEventListener( 'click', function ( e ) {
				var btn = e.target.closest( '.elementor-mcp-pro-filter' );
				if ( ! btn ) {
					return;
				}
				activeCategory = btn.getAttribute( 'data-category' ) || 'all';
				filterBar.querySelectorAll( '.elementor-mcp-pro-filter' ).forEach( function ( b ) {
					b.classList.toggle( 'is-active', b === btn );
				} );
				currentPage = 1;
				render();
			} );
		}

		render();
	}

	/**
	 * Premium prompts — "Sync Library" button.
	 */
	function initProSync() {
		document.querySelectorAll( '.elementor-mcp-pro-sync-btn' ).forEach( function ( btn ) {
			btn.addEventListener( 'click', function () {
				if ( typeof elphmcpToolsAdmin === 'undefined' || ! elphmcpToolsAdmin.ajaxUrl ) {
					return;
				}
				var original = btn.innerHTML;
				btn.disabled = true;
				btn.innerHTML = '<span class="dashicons dashicons-update spin" aria-hidden="true"></span> ' + ( elphmcpToolsAdmin.syncing || 'Syncing…' );

				// Action override via data-sync-action lets the same button
				// pattern work for prompts and templates. Falls back to the
				// prompts action for backwards compat with the existing UI.
				var action = btn.getAttribute( 'data-sync-action' ) || 'elphmcp_sync_pro_prompts';
				var body = new URLSearchParams();
				body.append( 'action', action );
				body.append( 'nonce', btn.getAttribute( 'data-nonce' ) || '' );

				fetch( elphmcpToolsAdmin.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
					body: body.toString(),
				} )
					.then( function ( r ) { return r.json(); } )
					.then( function ( res ) {
						if ( res && res.success ) {
							window.location.reload();
						} else {
							var msg = ( res && res.data && res.data.message ) ? res.data.message : 'Sync failed.';
							window.alert( msg );
							btn.disabled = false;
							btn.innerHTML = original;
						}
					} )
					.catch( function () {
						window.alert( 'Sync failed. Check your connection and try again.' );
						btn.disabled = false;
						btn.innerHTML = original;
					} );
			} );
		} );
	}

	/**
	 * Templates page — Apply-to-New-Page and Import-to-Library buttons.
	 * Single delegated click handler routes to whichever AJAX action the
	 * button is configured for. Both open the result in a new tab on success.
	 */
	function initProTemplateActions() {
		var grid = document.querySelector( '.elementor-mcp-template-grid' );
		if ( ! grid ) {
			return;
		}
		var applyNonce  = grid.getAttribute( 'data-apply-nonce' )  || '';
		var importNonce = grid.getAttribute( 'data-import-nonce' ) || '';

		grid.addEventListener( 'click', function ( e ) {
			var applyBtn  = e.target.closest( '.elementor-mcp-template-apply' );
			var importBtn = e.target.closest( '.elementor-mcp-template-import' );
			var btn = applyBtn || importBtn;
			if ( ! btn ) {
				return;
			}
			if ( typeof elphmcpToolsAdmin === 'undefined' || ! elphmcpToolsAdmin.ajaxUrl ) {
				return;
			}

			var isApply = !! applyBtn;
			var action  = isApply ? 'elphmcp_apply_pro_template' : 'elphmcp_import_pro_template';
			var nonce   = isApply ? applyNonce : importNonce;
			var pending = isApply ? 'Creating…' : 'Importing…';
			var failMsg = isApply ? 'Create failed.' : 'Import failed.';

			var category = btn.getAttribute( 'data-category-slug' ) || '';
			var template = btn.getAttribute( 'data-template-slug' ) || '';
			var original = btn.innerHTML;
			btn.disabled = true;
			btn.textContent = pending;

			var body = new URLSearchParams();
			body.append( 'action', action );
			body.append( 'nonce', nonce );
			body.append( 'category_slug', category );
			body.append( 'template_slug', template );
			if ( isApply ) {
				body.append( 'target_post_id', '0' );
			}

			fetch( elphmcpToolsAdmin.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
				body: body.toString(),
			} )
				.then( function ( r ) { return r.json(); } )
				.then( function ( res ) {
					var ok = res && res.success && res.data;
					// Apply → open the new page's Elementor editor.
					// Import → open the Saved Templates library list so the
					// user can see the new entry.
					var openUrl = ok ? ( isApply ? res.data.edit_url : res.data.library_url ) : '';
					if ( openUrl ) {
						window.open( openUrl, '_blank', 'noopener' );
						btn.disabled = false;
						btn.innerHTML = original;
					} else {
						var msg = ( res && res.data && res.data.message ) ? res.data.message : failMsg;
						window.alert( msg );
						btn.disabled = false;
						btn.innerHTML = original;
					}
				} )
				.catch( function () {
					window.alert( failMsg + ' Check your connection and try again.' );
					btn.disabled = false;
					btn.innerHTML = original;
				} );
		} );
	}

	/**
	 * Brand Kits page — transient success toast with an optional "View site" link.
	 *
	 * @param {string} message The toast message.
	 * @param {string} viewUrl Optional URL to surface as a "View site →" link.
	 */
	function showBrandKitToast( message, viewUrl ) {
		var toast = document.createElement( 'div' );
		toast.className = 'elementor-mcp-bk-toast';
		var span = document.createElement( 'span' );
		span.textContent = message;
		toast.appendChild( span );
		if ( viewUrl ) {
			var link = document.createElement( 'a' );
			link.href = viewUrl;
			link.target = '_blank';
			link.rel = 'noopener noreferrer';
			link.textContent = ( typeof elphmcpToolsAdmin !== 'undefined' && elphmcpToolsAdmin.viewSite ) ? elphmcpToolsAdmin.viewSite : 'View site →';
			toast.appendChild( link );
		}
		document.body.appendChild( toast );
		// Force reflow then animate in.
		window.requestAnimationFrame( function () {
			toast.classList.add( 'is-visible' );
		} );
		setTimeout( function () {
			toast.classList.remove( 'is-visible' );
			setTimeout( function () { toast.remove(); }, 400 );
		}, 7000 );
	}

	/**
	 * Brand Kits page — category filters, apply-with-confirmation modal, and
	 * restore-from-backup.
	 */
	function initBrandKits() {
		var root = document.querySelector( '.elementor-mcp-brand-kits' );
		if ( ! root || typeof elphmcpToolsAdmin === 'undefined' || ! elphmcpToolsAdmin.ajaxUrl ) {
			return;
		}

		var grid = root.querySelector( '.elementor-mcp-brand-kit-grid' );

		// Note: the category filter pills are handled by initGridPagination(),
		// which owns both filtering and pagination so they stay in sync.

		// Apply confirmation modal.
		var modal = root.querySelector( '.elementor-mcp-brand-kit-modal' );
		var pending = null;

		function closeModal() {
			if ( modal ) {
				modal.hidden = true;
			}
			pending = null;
		}

		if ( grid && modal ) {
			grid.addEventListener( 'click', function ( e ) {
				var btn = e.target.closest( '.elementor-mcp-brand-kit-apply' );
				if ( ! btn ) {
					return;
				}
				pending = {
					slug:  btn.getAttribute( 'data-kit-slug' ) || '',
					cat:   btn.getAttribute( 'data-category-slug' ) || '',
					title: btn.getAttribute( 'data-kit-title' ) || ''
				};
				var titleEl = modal.querySelector( '.elementor-mcp-brand-kit-modal__title' );
				if ( titleEl ) {
					var tpl = ( elphmcpToolsAdmin.applyKitTitle || 'Apply "%s" brand kit?' );
					titleEl.textContent = tpl.replace( '%s', pending.title );
				}
				var bk = modal.querySelector( '.elementor-mcp-brand-kit-modal__backup-input' );
				if ( bk ) {
					bk.checked = true;
				}
				modal.hidden = false;
			} );

			modal.addEventListener( 'click', function ( e ) {
				if ( e.target.closest( '[data-modal-dismiss]' ) ) {
					closeModal();
					return;
				}
				var confirmBtn = e.target.closest( '.elementor-mcp-brand-kit-modal__confirm' );
				if ( ! confirmBtn || ! pending ) {
					return;
				}

				var backup = modal.querySelector( '.elementor-mcp-brand-kit-modal__backup-input' );
				var doBackup = backup ? backup.checked : true;
				var title = pending.title;
				var orig = confirmBtn.textContent;
				confirmBtn.disabled = true;
				confirmBtn.textContent = elphmcpToolsAdmin.applying || 'Applying…';

				var body = new URLSearchParams();
				body.append( 'action', 'elphmcp_apply_brand_kit' );
				body.append( 'nonce', grid.getAttribute( 'data-apply-nonce' ) || '' );
				body.append( 'kit_slug', pending.slug );
				body.append( 'category_slug', pending.cat );
				body.append( 'backup', doBackup ? '1' : '0' );

				fetch( elphmcpToolsAdmin.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
					body: body.toString()
				} )
					.then( function ( r ) { return r.json(); } )
					.then( function ( res ) {
						confirmBtn.disabled = false;
						confirmBtn.textContent = orig;
						if ( res && res.success ) {
							closeModal();
							var applied = ( elphmcpToolsAdmin.kitApplied || '%s applied.' ).replace( '%s', title );
							showBrandKitToast( applied, res.data && res.data.view_url );
						} else {
							var msg = ( res && res.data && res.data.message ) ? res.data.message : 'Apply failed.';
							window.alert( msg );
						}
					} )
					.catch( function () {
						confirmBtn.disabled = false;
						confirmBtn.textContent = orig;
						window.alert( 'Apply failed. Check your connection and try again.' );
					} );
			} );
		}

		// Restore from backup.
		var restore = root.querySelector( '.elementor-mcp-brand-kit-restore' );
		if ( restore ) {
			var restoreBtn = restore.querySelector( '.elementor-mcp-brand-kit-restore-btn' );
			if ( restoreBtn ) {
				restoreBtn.addEventListener( 'click', function () {
					var select = restore.querySelector( '.elementor-mcp-brand-kit-backup-select' );
					var clobber = restore.querySelector( '.elementor-mcp-brand-kit-clobber-input' );
					if ( ! select || ! select.value ) {
						return;
					}
					if ( ! window.confirm( elphmcpToolsAdmin.restoreConfirm || 'Restore global colors and typography from this backup?' ) ) {
						return;
					}
					var orig = restoreBtn.textContent;
					restoreBtn.disabled = true;
					restoreBtn.textContent = elphmcpToolsAdmin.restoring || 'Restoring…';

					var body = new URLSearchParams();
					body.append( 'action', 'elphmcp_restore_brand_kit' );
					body.append( 'nonce', restore.getAttribute( 'data-restore-nonce' ) || '' );
					body.append( 'backup_id', select.value );
					body.append( 'full_clobber', ( clobber && clobber.checked ) ? '1' : '0' );

					fetch( elphmcpToolsAdmin.ajaxUrl, {
						method: 'POST',
						credentials: 'same-origin',
						headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
						body: body.toString()
					} )
						.then( function ( r ) { return r.json(); } )
						.then( function ( res ) {
							restoreBtn.disabled = false;
							restoreBtn.textContent = orig;
							if ( res && res.success ) {
								var msg = ( res.data && res.data.message ) ? res.data.message : 'Restored.';
								showBrandKitToast( msg, res.data && res.data.view_url );
							} else {
								var emsg = ( res && res.data && res.data.message ) ? res.data.message : 'Restore failed.';
								window.alert( emsg );
							}
						} )
						.catch( function () {
							restoreBtn.disabled = false;
							restoreBtn.textContent = orig;
							window.alert( 'Restore failed. Check your connection and try again.' );
						} );
				} );
			}
		}
	}

	/**
	 * Wire pagination (and the category filter it owns) into each library grid.
	 * Each call no-ops when its grid isn't on the current page, so it's safe to
	 * run all three regardless of which tab rendered.
	 */
	function initPagers() {
		initGridPagination( {
			gridSelector: '.elementor-mcp-pro-prompts-grid',
			cardSelector: '.elementor-mcp-pro-prompt-card',
			filterSelector: '.elementor-mcp-pro-prompts .elementor-mcp-pro-filters',
			pageSize: 12,
			label: 'prompts'
		} );
		initGridPagination( {
			gridSelector: '.elementor-mcp-template-grid',
			cardSelector: '.elementor-mcp-template-card',
			filterSelector: '.elementor-mcp-templates .elementor-mcp-pro-filters',
			pageSize: 12,
			label: 'templates'
		} );
		initGridPagination( {
			gridSelector: '.elementor-mcp-brand-kit-grid',
			cardSelector: '.elementor-mcp-brand-kit-card',
			filterSelector: '.elementor-mcp-brand-kits .elementor-mcp-pro-filters',
			pageSize: 12,
			label: 'brand kits'
		} );
		initGridPagination( {
			gridSelector: '.elementor-mcp-changelog-list',
			cardSelector: '.elementor-mcp-changelog-version',
			pageSize: 10,
			label: 'releases'
		} );
	}

	/**
	 * Slide-in code viewer overlay. Any element with [data-elphmcp-code-view] opens
	 * it; the code is read from the nearest .elphmcp-code-src in the same table cell
	 * (or a selector in the attribute's value). Provides Copy + Download.
	 */
	function initCodeOverlay() {
		if ( document.getElementById( 'elphmcp-code-overlay' ) ) {
			return;
		}
		var overlay = document.createElement( 'div' );
		overlay.id = 'elphmcp-code-overlay';
		overlay.className = 'elphmcp-code-overlay';
		overlay.innerHTML =
			'<div class="elphmcp-code-overlay__backdrop" data-elphmcp-close></div>' +
			'<div class="elphmcp-code-overlay__panel" role="dialog" aria-modal="true" aria-label="Code viewer">' +
				'<div class="elphmcp-code-overlay__header">' +
					'<span class="elphmcp-code-overlay__title"></span>' +
					'<button type="button" class="elphmcp-code-overlay__close" data-elphmcp-close aria-label="Close">&times;</button>' +
				'</div>' +
				'<div class="elphmcp-code-overlay__toolbar">' +
					'<button type="button" class="elphmcp-code-overlay__btn" data-elphmcp-copy></button>' +
					'<button type="button" class="elphmcp-code-overlay__btn" data-elphmcp-download></button>' +
				'</div>' +
				'<pre class="elphmcp-code-overlay__body"><code></code></pre>' +
			'</div>';
		document.body.appendChild( overlay );

		var titleEl = overlay.querySelector( '.elphmcp-code-overlay__title' );
		var codeEl  = overlay.querySelector( '.elphmcp-code-overlay__body code' );
		var copyBtn = overlay.querySelector( '[data-elphmcp-copy]' );
		var dlBtn   = overlay.querySelector( '[data-elphmcp-download]' );
		copyBtn.textContent = window.elphmcpToolsAdmin && window.elphmcpToolsAdmin.copy ? window.elphmcpToolsAdmin.copy : 'Copy';
		dlBtn.textContent   = window.elphmcpToolsAdmin && window.elphmcpToolsAdmin.download ? window.elphmcpToolsAdmin.download : 'Download';
		var filename = 'code.txt';

		function open( title, code, fname ) {
			titleEl.textContent = title || 'Code';
			codeEl.textContent = code || '';
			filename = fname || 'code.txt';
			copyBtn.textContent = window.elphmcpToolsAdmin && window.elphmcpToolsAdmin.copy ? window.elphmcpToolsAdmin.copy : 'Copy';
			overlay.classList.add( 'is-open' );
			document.body.style.overflow = 'hidden';
		}
		function close() {
			overlay.classList.remove( 'is-open' );
			document.body.style.overflow = '';
		}

		// Open from any trigger.
		document.addEventListener( 'click', function ( e ) {
			var trigger = e.target.closest( '[data-elphmcp-code-view]' );
			if ( ! trigger ) { return; }
			e.preventDefault();
			var sel = trigger.getAttribute( 'data-elphmcp-code-view' );
			var src = null;
			if ( sel ) { src = document.querySelector( sel ); }
			if ( ! src ) {
				var scope = trigger.closest( 'td' ) || trigger.parentNode;
				src = scope ? scope.querySelector( '.elphmcp-code-src' ) : null;
			}
			open(
				trigger.getAttribute( 'data-elphmcp-code-title' ) || 'Code',
				src ? src.textContent : '',
				trigger.getAttribute( 'data-elphmcp-code-filename' ) || 'code.txt'
			);
		} );

		overlay.addEventListener( 'click', function ( e ) {
			if ( e.target.closest( '[data-elphmcp-close]' ) ) { close(); }
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' === e.key && overlay.classList.contains( 'is-open' ) ) { close(); }
		} );

		copyBtn.addEventListener( 'click', function () {
			var text = codeEl.textContent || '';
			var done = function () {
				copyBtn.textContent = window.elphmcpToolsAdmin && window.elphmcpToolsAdmin.copied ? window.elphmcpToolsAdmin.copied : 'Copied!';
				setTimeout( function () { copyBtn.textContent = window.elphmcpToolsAdmin && window.elphmcpToolsAdmin.copy ? window.elphmcpToolsAdmin.copy : 'Copy'; }, 1500 );
			};
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( text ).then( done ).catch( function () { fallbackCopy( text, codeEl ); done(); } );
			} else {
				fallbackCopy( text, codeEl );
				done();
			}
		} );

		dlBtn.addEventListener( 'click', function () {
			var blob = new Blob( [ codeEl.textContent || '' ], { type: 'text/plain' } );
			var url  = URL.createObjectURL( blob );
			var a    = document.createElement( 'a' );
			a.href = url;
			a.download = filename;
			document.body.appendChild( a );
			a.click();
			document.body.removeChild( a );
			setTimeout( function () { URL.revokeObjectURL( url ); }, 1000 );
		} );
	}

	/**
	 * Clipboard fallback (older browsers / insecure context): select the code
	 * node and execCommand('copy').
	 *
	 * @param {string}      text Text to copy.
	 * @param {HTMLElement} node Element whose text can be range-selected.
	 */
	function fallbackCopy( text, node ) {
		try {
			var range = document.createRange();
			range.selectNodeContents( node );
			var sel = window.getSelection();
			sel.removeAllRanges();
			sel.addRange( range );
			document.execCommand( 'copy' );
			sel.removeAllRanges();
		} catch ( e ) {}
	}

	/**
	 * Copy text to the clipboard (Clipboard API with an execCommand fallback for
	 * older browsers / insecure contexts). Returns a Promise that always resolves.
	 *
	 * @param {string} text Text to copy.
	 * @return {Promise}
	 */
	function elphmcpCopyText( text ) {
		return new Promise( function ( resolve ) {
			if ( navigator.clipboard && navigator.clipboard.writeText ) {
				navigator.clipboard.writeText( text ).then( resolve ).catch( function () {
					elphmcpExecCopy( text );
					resolve();
				} );
			} else {
				elphmcpExecCopy( text );
				resolve();
			}
		} );
	}

	function elphmcpExecCopy( text ) {
		try {
			var ta = document.createElement( 'textarea' );
			ta.value = text;
			ta.style.position = 'fixed';
			ta.style.opacity = '0';
			document.body.appendChild( ta );
			ta.select();
			document.execCommand( 'copy' );
			document.body.removeChild( ta );
		} catch ( e ) {}
	}

	/**
	 * Click-to-copy for any [data-elphmcp-copy-text] element (e.g. a shortcode
	 * chip). Copies the attribute value (or the element text) and flashes a
	 * "Copied!" tooltip via the .is-copied class.
	 */
	function initClickToCopy() {
		document.addEventListener( 'click', function ( e ) {
			var el = e.target.closest( '[data-elphmcp-copy-text]' );
			if ( ! el ) { return; }
			var text = el.getAttribute( 'data-elphmcp-copy-text' ) || el.textContent || '';
			elphmcpCopyText( text ).then( function () {
				el.classList.add( 'is-copied' );
				clearTimeout( el._elphmcpCopiedTimer );
				el._elphmcpCopiedTimer = setTimeout( function () { el.classList.remove( 'is-copied' ); }, 1200 );
			} );
		} );
		document.addEventListener( 'keydown', function ( e ) {
			if ( ( 'Enter' === e.key || ' ' === e.key ) && e.target && e.target.matches && e.target.matches( '[data-elphmcp-copy-text]' ) ) {
				e.preventDefault();
				e.target.click();
			}
		} );
	}

	// -------------------------------------------------------------------------
	// Connection tab — client picker helpers
	// -------------------------------------------------------------------------

	function elphmcpEscapeHtml( s ) {
		return String( s ).replace( /[&<>"']/g, function ( c ) {
			return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ];
		} );
	}

	// Translated strings for this section, printed by page-connection.php.
	var elphmcpStrings = null;
	function elphmcpT( key, value ) {
		if ( ! elphmcpStrings ) {
			var host = document.getElementById( 'elementor-mcp-client-options' );
			try { elphmcpStrings = JSON.parse( host.getAttribute( 'data-strings' ) ) || {}; } catch ( e ) { elphmcpStrings = {}; }
		}
		var text = elphmcpStrings[ key ] || key;
		return undefined === value ? text : text.replace( '%s', function () { return value; } );
	}

	// The credentials the configs are built from: the generated ones, or
	// recognisable placeholders so the instructions can be read beforehand.
	function elphmcpCreds() {
		var c = window.elphmcpConn || {};
		return {
			endpoint: c.endpoint || elphmcpToolsAdmin.mcpEndpoint,
			siteUrl: c.siteUrl || elphmcpToolsAdmin.siteUrl || '',
			username: c.b64 ? c.username : elphmcpSelectedLogin(),
			appPassword: c.b64 ? c.appPassword : 'xxxx xxxx xxxx xxxx xxxx xxxx',
			b64: c.b64 || 'BASE64_OF_USERNAME:APP_PASSWORD'
		};
	}
	function elphmcpSelectedLogin() {
		var sel = document.getElementById( 'elementor-mcp-b64-username' );
		var opt = sel && sel.options[ sel.selectedIndex ];
		return ( opt && opt.getAttribute( 'data-login' ) ) || 'admin';
	}

	function elphmcpClientById( id ) {
		var list = ( elphmcpToolsAdmin.connectionClients || [] );
		for ( var i = 0; i < list.length; i++ ) { if ( list[ i ].id === id ) { return list[ i ]; } }
		return null;
	}

	// Per-site MCP server name derived from the domain, so multiple connected sites
	// don't collide in a client's config (e.g. "elphmcp-sociable-sylvain-z29-zipwp-dev").
	function elphmcpServerName() {
		var host = '';
		try { host = new URL( window.elphmcpConn.siteUrl || window.elphmcpConn.endpoint ).hostname; } catch ( e ) { host = ''; }
		host = ( host || '' ).replace( /^www\./, '' ).replace( /[^a-zA-Z0-9]+/g, '-' ).replace( /^-+|-+$/g, '' ).toLowerCase();
		return host ? ( 'elphmcp-' + host ) : 'elphmcp';
	}

	// Build the JSON config object for a given client + json-variant key.
	function elphmcpJsonConfig( variant ) {
		var c = elphmcpCreds();
		var key = elphmcpServerName();
		var npx = { command: 'npx', args: [ '-y', '@paulopegasif/elphmcp-proxy@latest' ],
			env: { WP_URL: c.siteUrl, WP_USERNAME: c.username, WP_APP_PASSWORD: c.appPassword, MCP_PROTOCOL_VERSION: '2024-11-05' } };
		var http = { type: 'http', url: c.endpoint, headers: { Authorization: 'Basic ' + c.b64 } };
		var servers = {};
		if ( variant === 'npx' )  { servers[ key ] = Object.assign( { type: 'stdio' }, npx ); return { mcpServers: servers }; }
		if ( variant === 'http' ) { servers[ key ] = http; return { mcpServers: servers }; }
		if ( variant === 'remote' ) {
			servers[ key ] = { command: 'npx', args: [ '-y', 'mcp-remote', c.endpoint, '--header', 'Authorization: Basic ' + c.b64 ] };
			return { mcpServers: servers };
		}
		if ( variant === 'wpcli' ) {
			servers[ key ] = { command: 'wp', args: [ 'mcp-adapter', 'serve', '--server=elphmcp-server', '--user=' + elphmcpSelectedLogin(), '--path=/path/to/wordpress' ] };
		}
		return { mcpServers: servers };
	}

	// OpenClaw ~/.openclaw/openclaw.json — the server lives under mcp.servers (NOT
	// the top-level mcpServers other clients use). openclaw.json almost always
	// already has other top-level keys, so we emit the "mcp" PROPERTY to merge in
	// rather than a full { … } object that would clobber the file.
	function elphmcpOpenclawConfig( variant ) {
		var c = elphmcpCreds(), n = elphmcpServerName(), server;
		if ( variant === 'npx' ) {
			server = { command: 'npx', args: [ '-y', '@paulopegasif/elphmcp-proxy@latest' ],
				env: { WP_URL: c.siteUrl, WP_USERNAME: c.username, WP_APP_PASSWORD: c.appPassword, MCP_PROTOCOL_VERSION: '2024-11-05' } };
		} else {
			server = { url: c.endpoint, transport: 'streamable-http', headers: { Authorization: 'Basic ' + c.b64 } };
		}
		var inner = { servers: {} };
		inner.servers[ n ] = server;
		return '"mcp": ' + JSON.stringify( inner, null, 4 );
	}

	// Hermes ~/.hermes/config.yaml — mcp_servers (YAML). Hand-rendered so the output
	// matches Hermes' documented shape exactly.
	function elphmcpHermesConfig( variant ) {
		var c = elphmcpCreds(), n = elphmcpServerName();
		if ( variant === 'npx' ) {
			return 'mcp_servers:\n' +
				'  ' + n + ':\n' +
				'    command: "npx"\n' +
				'    args: ["-y", "@paulopegasif/elphmcp-proxy@latest"]\n' +
				'    env:\n' +
				'      WP_URL: "' + c.siteUrl + '"\n' +
				'      WP_USERNAME: "' + c.username + '"\n' +
				'      WP_APP_PASSWORD: "' + c.appPassword + '"\n' +
				'      MCP_PROTOCOL_VERSION: "2024-11-05"';
		}
		return 'mcp_servers:\n' +
			'  ' + n + ':\n' +
			'    url: "' + c.endpoint + '"\n' +
			'    headers:\n' +
			'      Authorization: "Basic ' + c.b64 + '"';
	}

	// Codex config.toml — streamable HTTP (expects `http_headers`, an inline table).
	function elphmcpTomlConfig() {
		var c = elphmcpCreds(), n = elphmcpServerName();
		return '[mcp_servers.' + n + ']\n' +
			'url = "' + c.endpoint + '"\n' +
			'http_headers = { "Authorization" = "Basic ' + c.b64 + '" }';
	}

	// Codex config.toml — Node proxy over stdio (free npx alternative; robust with
	// clients that struggle with the streamable-HTTP session handshake).
	function elphmcpTomlStdioConfig() {
		var c = elphmcpCreds(), n = elphmcpServerName();
		return '[mcp_servers.' + n + ']\n' +
			'command = "npx"\n' +
			'args = ["-y", "@paulopegasif/elphmcp-proxy@latest"]\n\n' +
			'[mcp_servers.' + n + '.env]\n' +
			'WP_URL = "' + c.siteUrl + '"\n' +
			'WP_USERNAME = "' + c.username + '"\n' +
			'WP_APP_PASSWORD = "' + c.appPassword + '"\n' +
			'MCP_PROTOCOL_VERSION = "2024-11-05"';
	}

	// --- DOM builders. Everything user- or site-derived goes in as a text node. ---
	function elphmcpEl( tag, className, text ) {
		var node = document.createElement( tag );
		if ( className ) { node.className = className; }
		if ( undefined !== text ) { node.textContent = text; }
		return node;
	}

	// Colour keys and strings of a JSON / TOML / YAML snippet. The concatenated
	// text nodes are always exactly `text`.
	function elphmcpHighlight( target, text ) {
		var token = /"(?:\\.|[^"\\])*"|^[ \t]*[\w.-]+(?=\s*[:=])/gm;
		var last = 0, m;
		while ( ( m = token.exec( text ) ) ) {
			target.appendChild( document.createTextNode( text.slice( last, m.index ) ) );
			var isKey = m[ 0 ].charAt( 0 ) !== '"' || /^\s*[:=]/.test( text.slice( token.lastIndex ) );
			target.appendChild( elphmcpEl( 'span', isKey ? 'elphmcp-code-key' : 'elphmcp-code-str', m[ 0 ] ) );
			last = token.lastIndex;
		}
		target.appendChild( document.createTextNode( text.slice( last ) ) );
	}

	/**
	 * One dark code block with a file name and a Copy button.
	 *
	 * @param {string}  title  Line above the block ('' for none).
	 * @param {string}  file   File name or kind of snippet shown in the header.
	 * @param {string}  text   Exact text to show and copy.
	 * @param {boolean} config Config file (coloured, scrolls) or a command / value (wraps).
	 * @return {DocumentFragment}
	 */
	var elphmcpBlockId = 0;
	function elphmcpCopyBlock( title, file, text, config ) {
		var out = document.createDocumentFragment();
		var id = 'elphmcp-opt-' + ( ++elphmcpBlockId );
		if ( title ) { out.appendChild( elphmcpEl( 'p', 'elphmcp-conn-label', title ) ); }

		var box = elphmcpEl( 'div', 'elph-code' );
		var head = elphmcpEl( 'div', 'elph-code-head' );
		head.appendChild( elphmcpEl( 'span', '', file ) );
		var btn = elphmcpEl( 'button', 'elphmcp-code-copy elph-copy-btn', elphmcpT( 'copy' ) );
		btn.type = 'button';
		btn.setAttribute( 'data-target', id );
		btn.setAttribute( 'aria-label', elphmcpT( 'copyLabel', file ) );
		head.appendChild( btn );
		box.appendChild( head );

		var pre = elphmcpEl( 'pre', config ? '' : 'elphmcp-code-wrap' );
		pre.tabIndex = 0;
		var code = elphmcpEl( 'code' );
		code.id = id;
		if ( config ) { elphmcpHighlight( code, text ); } else { code.textContent = text; }
		pre.appendChild( code );
		box.appendChild( pre );
		out.appendChild( box );
		return out;
	}

	// The selected authentication method (falls back to whatever is available).
	function elphmcpAuthMethod() {
		var r = document.querySelector( 'input[name="elphmcp_auth_method"]:checked' );
		if ( r ) { return r.value; }
		return ( typeof elphmcpToolsAdmin !== 'undefined' && elphmcpToolsAdmin.oauthEnabled ) ? 'oauth' : 'app-password';
	}

	// --- OAuth setup rendering (no credentials — browser sign-in supplies auth) ---
	function elphmcpFill( tpl, name, endpoint ) {
		return String( tpl ).replace( /%NAME%/g, name ).replace( /%ENDPOINT%/g, endpoint );
	}
	function elphmcpStep( title, desc ) {
		var out = document.createDocumentFragment();
		out.appendChild( elphmcpEl( 'p', 'elphmcp-conn-label', title ) );
		if ( desc ) { out.appendChild( elphmcpEl( 'p', 'elph-muted', desc ) ); }
		return out;
	}
	function elphmcpSigninText() {
		return ( typeof elphmcpToolsAdmin !== 'undefined' && elphmcpToolsAdmin.oauthSignin ) ||
			'The next time your AI client connects, your browser opens so you can authorize it. Approve to finish connecting.';
	}
	function elphmcpOAuthDeeplink( kind, name, endpoint, label ) {
		var url = '';
		if ( kind === 'cursor' ) {
			url = 'cursor://anysphere.cursor-deeplink/mcp/install?name=' + encodeURIComponent( name ) +
				'&config=' + btoa( JSON.stringify( { url: endpoint } ) );
		} else if ( kind === 'claude-ai' ) {
			url = 'https://claude.ai/customize/connectors?modal=add-custom-connector&connectorName=' +
				encodeURIComponent( name ) + '&connectorUrl=' + encodeURIComponent( endpoint );
		}
		var link = elphmcpEl( 'a', 'elph-btn elph-btn--primary', label );
		link.href = url;
		var row = elphmcpEl( 'p' );
		if ( url ) { row.appendChild( link ); }
		return row;
	}

	function elphmcpRenderOAuth( client ) {
		var endpoint = elphmcpCreds().endpoint;
		var name = elphmcpServerName();
		var o = client.oauth;
		var out = document.createDocumentFragment();
		var signIn = function ( title ) { out.appendChild( elphmcpStep( title, elphmcpSigninText() ) ); };

		if ( o && o.type === 'cmd' ) {
			out.appendChild( elphmcpStep( elphmcpT( 'runTerminal' ) ) );
			out.appendChild( elphmcpCopyBlock( '', elphmcpT( 'terminal' ), elphmcpFill( o.cmd, name, endpoint ) ) );
			signIn( elphmcpT( 'signIn' ) );
		} else if ( o && o.type === 'connector' ) {
			var app = o.app || elphmcpT( 'yourClient' );
			if ( o.deeplink ) { out.appendChild( elphmcpOAuthDeeplink( o.deeplink, name, endpoint, elphmcpT( 'addConnector', app ) ) ); }
			if ( o.note ) { out.appendChild( elphmcpEl( 'p', 'elph-muted', o.note ) ); }
			out.appendChild( elphmcpStep( elphmcpT( 'openConnectors' ), elphmcpT( 'openConnDesc', app ) ) );
			out.appendChild( elphmcpStep( elphmcpT( 'customConn' ) ) );
			out.appendChild( elphmcpCopyBlock( '', elphmcpT( 'name' ), name ) );
			out.appendChild( elphmcpStep( elphmcpT( 'enterUrl' ), elphmcpT( 'enterUrlDesc' ) ) );
			out.appendChild( elphmcpCopyBlock( '', elphmcpT( 'serverUrl' ), endpoint ) );
		} else if ( o && o.type === 'steps' ) {
			( o.steps || [] ).forEach( function ( s ) {
				out.appendChild( s.copy
					? elphmcpCopyBlock( '', s.title || '', elphmcpFill( s.copy, name, endpoint ) )
					: elphmcpStep( s.title || '', s.desc ? elphmcpFill( s.desc, name, endpoint ) : '' ) );
			} );
		} else if ( o && o.type === 'config' ) {
			if ( o.deeplink ) { out.appendChild( elphmcpOAuthDeeplink( o.deeplink, name, endpoint, elphmcpT( 'oneClick' ) ) ); }
			out.appendChild( elphmcpStep( elphmcpT( 'openConfig' ) ) );
			( o.paths || [] ).forEach( function ( p ) {
				var line = elphmcpEl( 'p', 'elph-muted' );
				line.appendChild( elphmcpEl( 'code', '', p.path ) );
				line.appendChild( document.createTextNode( p.label ? ' ' + p.label : '' ) );
				out.appendChild( line );
			} );
			out.appendChild( elphmcpStep( elphmcpT( 'addServer' ), o.merge_msg || elphmcpT( 'mergeDesc' ) ) );
			var path = ( o.paths && o.paths[ 0 ] && o.paths[ 0 ].path ) || '';
			out.appendChild( elphmcpCopyBlock( '', path.split( '/' ).pop() || elphmcpT( 'json' ), elphmcpFill( o.template, name, endpoint ), true ) );
			if ( o.note ) { out.appendChild( elphmcpEl( 'p', 'elph-muted', elphmcpFill( o.note, name, endpoint ) ) ); }
			signIn( elphmcpT( 'restart' ) );
		} else {
			out.appendChild( elphmcpStep( elphmcpT( 'addHttpServer' ) ) );
			out.appendChild( elphmcpCopyBlock( '', elphmcpT( 'serverUrl' ), endpoint ) );
			signIn( elphmcpT( 'signIn' ) );
		}
		return out;
	}

	// The .mcpb bundle (Claude Desktop): needs real credentials.
	function elphmcpRenderBundle( ready ) {
		var out = document.createDocumentFragment();
		out.appendChild( elphmcpStep( elphmcpT( 'bundleTitle' ), elphmcpT( 'bundleDesc' ) ) );
		if ( ready ) {
			var warn = elphmcpEl( 'p', 'elph-note elph-note--warn' );
			warn.appendChild( elphmcpEl( 'strong', '', elphmcpT( 'bundleWarnLead' ) ) );
			warn.appendChild( document.createTextNode( ' ' + elphmcpT( 'bundleWarn' ) ) );
			out.appendChild( warn );
		}
		var row = elphmcpEl( 'div', 'elph-actions' );
		var dl = elphmcpEl( 'button', 'elph-btn elph-btn--secondary', elphmcpT( 'bundleButton' ) );
		dl.type = 'button';
		dl.id = 'elementor-mcp-mcpb-download';
		dl.disabled = ! ready;
		dl.addEventListener( 'click', function () {
			document.getElementById( 'elementor-mcp-mcpb-user-id' ).value = window.elphmcpConn.userId;
			document.getElementById( 'elementor-mcp-mcpb-app-password' ).value = window.elphmcpConn.appPassword;
			document.getElementById( 'elementor-mcp-mcpb-form' ).submit();
		} );
		row.appendChild( dl );
		if ( ! ready ) { row.appendChild( elphmcpEl( 'span', 'elph-muted', elphmcpT( 'bundleNeedsPw' ) ) ); }
		out.appendChild( row );
		return out;
	}

	// Config variants: title key, default file name, text builder.
	function elphmcpConfigBlock( client, variant ) {
		var json = function () { return JSON.stringify( elphmcpJsonConfig( variant ), null, 4 ); };
		var map = {
			'toml': [ 'titleHttp', elphmcpTomlConfig ],
			'toml-stdio': [ 'titleNpx', elphmcpTomlStdioConfig ],
			'openclaw-http': [ 'titleHttp', function () { return elphmcpOpenclawConfig( 'http' ); } ],
			'openclaw-npx': [ 'titleNpx', function () { return elphmcpOpenclawConfig( 'npx' ); } ],
			'hermes-http': [ 'titleHttp', function () { return elphmcpHermesConfig( 'http' ); } ],
			'hermes-npx': [ 'titleNpx', function () { return elphmcpHermesConfig( 'npx' ); } ],
			'npx': [ 'titleNpx', json ],
			'http': [ 'titleHttp', json ],
			'remote': [ 'titleRemote', json ],
			'wpcli': [ 'titleWpcli', json ]
		};
		var files = {
			'claude-desktop': 'claude_desktop_config.json',
			'claude-code': '.mcp.json',
			'cursor': 'mcp.json',
			'codex': 'config.toml',
			'antigravity': 'mcp_config.json',
			'openclaw': 'openclaw.json',
			'hermes': 'config.yaml'
		};
		var entry = map[ variant ];
		return elphmcpCopyBlock( elphmcpT( entry[ 0 ] ), files[ client.id ] || elphmcpT( 'json' ), entry[ 1 ](), true );
	}

	// Application-password instructions: the recommended way first, the bundle
	// next, every alternative inside one collapsed section.
	function elphmcpRenderPassword( client ) {
		var out = document.createDocumentFragment();
		var m = client.methods;
		var c = elphmcpCreds();
		var ready = !! window.elphmcpConn.b64;
		var blocks = [];

		if ( m.cli ) {
			blocks.push( elphmcpCopyBlock( elphmcpT( 'titleCli' ), elphmcpT( 'terminal' ),
				elphmcpFill( m.cli, elphmcpServerName(), c.endpoint ).replace( /%B64%/g, c.b64 ) ) );
		}
		( m.json || [] ).forEach( function ( variant ) { blocks.push( elphmcpConfigBlock( client, variant ) ); } );
		if ( m.ai_prompt ) {
			blocks.push( elphmcpCopyBlock( elphmcpT( 'titlePrompt' ), elphmcpT( 'prompt' ),
				'Add an MCP server named "' + elphmcpServerName() + '" at ' + c.endpoint +
				' using the HTTP transport with header  Authorization: Basic ' + c.b64 ) );
		}
		if ( client.guide ) {
			// Trusted, server-built HTML; the live values are escaped.
			var guide = elphmcpEl( 'div', 'elphmcp-conn-guide-box' );
			guide.innerHTML = client.guide
				.replace( /%NAME%/g, elphmcpEscapeHtml( elphmcpServerName() ) )
				.replace( /%ENDPOINT%/g, elphmcpEscapeHtml( c.endpoint ) )
				.replace( /%B64%/g, elphmcpEscapeHtml( c.b64 ) );
			var guideWrap = document.createDocumentFragment();
			guideWrap.appendChild( elphmcpEl( 'p', 'elphmcp-conn-label', client.guide_title || elphmcpT( 'guide' ) ) );
			guideWrap.appendChild( guide );
			blocks.push( guideWrap );
		}

		if ( client.local ) {
			out.appendChild( elphmcpEl( 'p', 'elph-muted', elphmcpT( 'wpcliNote' ) ) );
		} else if ( ! ready ) {
			out.appendChild( elphmcpEl( 'p', 'elph-muted', elphmcpT( 'placeholder' ) ) );
		}
		if ( blocks.length ) { out.appendChild( blocks.shift() ); }
		if ( m.bundle ) { out.appendChild( elphmcpRenderBundle( ready ) ); }
		if ( blocks.length ) {
			var more = elphmcpEl( 'details', 'elphmcp-conn-details' );
			more.appendChild( elphmcpEl( 'summary', '', elphmcpT( 'other' ) ) );
			blocks.forEach( function ( block ) { more.appendChild( block ); } );
			out.appendChild( more );
		}
		return out;
	}

	function elphmcpSelectClient( id ) {
		var client = elphmcpClientById( id );
		if ( ! client ) { return; }
		if ( ! window.elphmcpConn ) { window.elphmcpConn = { endpoint: elphmcpToolsAdmin.mcpEndpoint }; }
		window.localStorage.setItem( 'elphmcpConnClient', id );

		var cards = document.querySelectorAll( '.elementor-mcp-client-card' );
		for ( var i = 0; i < cards.length; i++ ) {
			var on = cards[ i ].getAttribute( 'data-client' ) === id;
			cards[ i ].classList.toggle( 'is-selected', on );
			cards[ i ].classList.toggle( 'is-active', on );
			cards[ i ].setAttribute( 'aria-selected', on ? 'true' : 'false' );
		}

		var host = document.getElementById( 'elementor-mcp-client-options' );
		if ( ! host ) { return; }
		host.setAttribute( 'aria-labelledby', 'elphmcp-client-tab-' + id );
		host.textContent = '';
		host.appendChild( 'oauth' === elphmcpAuthMethod() && ! client.local
			? elphmcpRenderOAuth( client )
			: elphmcpRenderPassword( client ) );
	}

	// Arrow keys move between the tabs of the Connection tablists.
	document.addEventListener( 'keydown', function ( e ) {
		var dir = { ArrowRight: 1, ArrowLeft: -1 }[ e.key ];
		var tab = dir && e.target.closest ? e.target.closest( '.elementor-mcp-connection [role="tab"]' ) : null;
		if ( ! tab ) { return; }
		var tabs = Array.prototype.slice.call( tab.parentNode.querySelectorAll( '[role="tab"]' ) );
		var next = tabs[ ( tabs.indexOf( tab ) + dir + tabs.length ) % tabs.length ];
		e.preventDefault();
		next.focus();
		next.click();
	} );

	// Delegate card clicks.
	document.addEventListener( 'click', function ( e ) {
		var card = e.target.closest ? e.target.closest( '.elementor-mcp-client-card' ) : null;
		if ( card ) { elphmcpSelectClient( card.getAttribute( 'data-client' ) ); }
	} );

	// Context page: char/token counter, starter template, live preview.
	function initContextPage() {
		var ta = document.getElementById( 'elementor-mcp-context-text' );
		if ( ! ta ) { return; }
		var counter = document.getElementById( 'elementor-mcp-context-counter' );
		var preview = document.getElementById( 'elementor-mcp-context-preview' );
		var toggle  = document.querySelector( 'input[name="elphmcp_site_context_enabled"]' );
		var tplBtn  = document.getElementById( 'elementor-mcp-context-template' );
		var max     = parseInt( ta.getAttribute( 'maxlength' ) || '20000', 10 );
		var base    = ( elphmcpToolsAdmin && elphmcpToolsAdmin.siteContextBase ) || '';
		var delim   = ( elphmcpToolsAdmin && elphmcpToolsAdmin.siteContextDelimiter ) || '\n\n## Site context\n\n';

		function refresh() {
			var len = ta.value.length;
			var tokens = Math.ceil( len / 4 );
			if ( counter ) {
				counter.textContent = len + ' characters · ~' + tokens + ' tokens';
				counter.classList.toggle( 'is-warn', len > max * 0.9 );
			}
			if ( preview ) {
				var ctx = ta.value.replace( /^\s+|\s+$/g, '' );
				var on = ! toggle || toggle.checked;
				preview.textContent = ( on && ctx ) ? ( base + delim + ctx ) : base;
			}
		}

		ta.addEventListener( 'input', refresh );
		if ( toggle ) { toggle.addEventListener( 'change', refresh ); }
		if ( tplBtn ) {
			tplBtn.addEventListener( 'click', function () {
				if ( ta.value.trim() && ! window.confirm( 'Replace the current context with the starter template?' ) ) { return; }
				ta.value = elphmcpContextTemplate();
				refresh();
				ta.focus();
			} );
		}
		refresh();
	}

	function elphmcpContextTemplate() {
		return [
			'# About this site',
			'',
			'## Business identity',
			'- Name:',
			'- What we do:',
			'- Primary audience:',
			'',
			'## Brand voice & tone',
			'- ',
			'',
			'## Content & SEO rules',
			'- ',
			'',
			'## Technical / Elementor constraints',
			'- ',
			'',
			'## Guardrails (what NOT to do)',
			'- '
		].join( '\n' );
	}

	// Initialize on DOM ready.
	/**
	 * Header tab nav overflow controls: show prev/next arrows when the tabs
	 * exceed the viewport (small desktops), scrolling the nav on click. Touch
	 * devices still swipe natively. Arrows auto-hide at each end and when the
	 * nav fits. The active tab is scrolled into view on load.
	 */
	function initNavArrows() {
		var wrap = document.querySelector( '.elphmcp-appnav-wrap' );
		if ( ! wrap ) { return; }
		var nav  = wrap.querySelector( '.elphmcp-appnav' );
		var prev = wrap.querySelector( '.elphmcp-appnav-arrow--prev' );
		var next = wrap.querySelector( '.elphmcp-appnav-arrow--next' );
		if ( ! nav || ! prev || ! next ) { return; }

		function update() {
			var max = nav.scrollWidth - nav.clientWidth;
			var overflowing = max > 2;
			prev.hidden = ! overflowing || nav.scrollLeft <= 1;
			next.hidden = ! overflowing || nav.scrollLeft >= max - 1;
			wrap.classList.toggle( 'is-overflowing', overflowing );
		}
		function step( dir ) {
			nav.scrollBy( { left: dir * Math.max( 160, Math.round( nav.clientWidth * 0.7 ) ), behavior: 'smooth' } );
		}

		prev.addEventListener( 'click', function () { step( -1 ); } );
		next.addEventListener( 'click', function () { step( 1 ); } );
		nav.addEventListener( 'scroll', update, { passive: true } );
		window.addEventListener( 'resize', update );
		// Tab widths change once the webfont finishes loading, and the
		// container can resize without a window resize (admin menu fold, etc.),
		// so re-measure on those too. Otherwise the last tab can sit clipped
		// with no arrow showing.
		window.addEventListener( 'load', update );
		if ( document.fonts && document.fonts.ready ) {
			document.fonts.ready.then( update );
		}
		if ( 'undefined' !== typeof window.ResizeObserver ) {
			new window.ResizeObserver( update ).observe( nav );
		}

		// Bring the active tab into view (in case it's off-screen on a narrow window).
		var active = nav.querySelector( '.elphmcp-appnav-item.is-active' );
		if ( active && active.scrollIntoView ) {
			active.scrollIntoView( { inline: 'center', block: 'nearest' } );
		}
		update();
	}

	/**
	 * Header Help menu: a native <details>, so it opens by click and keyboard
	 * without JS. This only adds closing on Escape and on an outside click.
	 */
	function initHelpMenu() {
		var menu = document.querySelector( 'details.elphmcp-help-menu' );
		if ( ! menu ) { return; }
		document.addEventListener( 'click', function ( e ) {
			if ( menu.open && ! menu.contains( e.target ) ) { menu.open = false; }
		} );
		menu.addEventListener( 'keydown', function ( e ) {
			if ( 'Escape' !== e.key || ! menu.open ) { return; }
			menu.open = false;
			menu.querySelector( 'summary' ).focus();
		} );
	}

	function initAll() {
		initToolsForm();
		initBase64Generator();
		initCopyButtons();
		initPagers();
		initProSync();
		initProTemplateActions();
		initBrandKits();
		initCodeOverlay();
		initClickToCopy();
		initContextPage();
		initNavArrows();
		initHelpMenu();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', initAll );
	} else {
		initAll();
	}
})();
