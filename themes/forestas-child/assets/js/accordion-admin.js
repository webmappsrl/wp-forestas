/*
 * Riquadro «Accordion» dell'editor (oc:9197, inc/accordion-admin.php): apre, aggiunge, toglie e sposta voci e gruppi.
 * L'editor del testo si crea quando la voce si apre la prima volta, così 21 voci non creano 21 editor; prima di spostare
 * una voce si toglie (il testo torna nella textarea) e dopo si ricrea, perché TinyMCE non sopravvive a uno spostamento nel
 * DOM.
 */
(function ($) {
	'use strict';

	var box = document.querySelector('.forestas-accordion-box');
	if (!box) {
		return;
	}
	var texts = JSON.parse(box.getAttribute('data-texts'));
	var groupList = box.querySelector('.forestas-accordion-groups');
	if (!groupList) {
		return;
	}
	var dirty = false;

	function all(selector, root) {
		return Array.prototype.slice.call((root || groupList).querySelectorAll(selector));
	}

	function groups() {
		return Array.prototype.slice.call(groupList.children);
	}

	function listOf(group) {
		return group.querySelector('.forestas-accordion-items');
	}

	function groupOf(node) {
		return node.closest('.forestas-accordion-group');
	}

	function groupPart(group, name) {
		return group.querySelector('.forestas-accordion-group__' + name);
	}

	function groupName(group) {
		return groupPart(group, 'title').value.trim() || texts.group.replace('%s', groups().indexOf(group) + 1);
	}

	function part(item, name) {
		return item.querySelector('.forestas-accordion-item__' + name);
	}

	// Come forestas_accordion_has_text(): tag e spazi non contano
	function hasText(html) {
		return new DOMParser().parseFromString(html, 'text/html').body.textContent.replace(/[\s\u00a0]+/g, '') !== '';
	}

	function currentText(item) {
		var textarea = part(item, 'text');
		var editor = window.tinymce ? window.tinymce.get(textarea.id) : null;
		return editor && editor.initialized && !editor.isHidden() ? editor.getContent() : textarea.value;
	}

	/** Testo della voce nella forma della scheda «Codice», senza contare gli spazi: è uguale in visuale e in codice. */
	function comparableText(item) {
		var textarea = part(item, 'text');
		var editor = window.tinymce ? window.tinymce.get(textarea.id) : null;
		var text = editor && editor.initialized && !editor.isHidden() ? window.wp.editor.removep(editor.getContent()) : textarea.value;
		return text.replace(/\s+/g, ' ').trim();
	}

	function refresh(item) {
		var title = part(item, 'title').value.trim();
		part(item, 'label').textContent = title || texts.untitled;
		item.querySelectorAll('.forestas-accordion-name').forEach(function (name) {
			name.textContent = title || texts.untitled;
		});
		item.classList.toggle('is-incomplete', !title || !hasText(currentText(item)));
	}

	function refreshGroup(group) {
		var list = listOf(group);
		var title = groupPart(group, 'title').value.trim();
		group.querySelector('h3').textContent = groupName(group);
		all('.forestas-accordion-group__head .forestas-accordion-name, .forestas-accordion-add .forestas-accordion-name', group).forEach(function (name) {
			name.textContent = groupName(group);
		});
		group.classList.toggle('is-empty', !list.querySelector('.forestas-accordion-item:not(.is-incomplete)') && (title !== '' || groups().length > 1));
	}

	// aria-disabled e non disabled: il pulsante appena premuto non deve perdere il fuoco
	function setDisabled(button, disabled) {
		button.setAttribute('aria-disabled', disabled ? 'true' : 'false');
	}

	/** Dopo ogni cambio di voci o gruppi: nomi, comandi e gruppo scritto nel campo di ogni voce. */
	function refreshAll() {
		var current = groups();
		current.forEach(function (group, index) {
			setDisabled(groupPart(group, 'up'), index === 0);
			setDisabled(groupPart(group, 'down'), index === current.length - 1);
			Array.prototype.forEach.call(listOf(group).children, function (item) {
				part(item, 'group').name = 'wpf_accordion_layout[' + group.getAttribute('data-id') + '][items][]';
				setDisabled(part(item, 'up'), index === 0 && !item.previousElementSibling);
				setDisabled(part(item, 'down'), index === current.length - 1 && !item.nextElementSibling);
			});
			refreshGroup(group);
		});
	}

	function refreshItem(item) {
		refresh(item);
		refreshGroup(groupOf(item));
	}

	function createEditor(item) {
		var textarea = part(item, 'text');
		if (item.hasEditor || !window.wp || !window.wp.editor) {
			return;
		}
		item.hasEditor = true;
		window.wp.editor.initialize(textarea.id, {
			tinymce: {
				wpautop: true,
				toolbar1: 'bold,italic,bullist,numlist,link,unlink,undo,redo',
				toolbar2: '',
				height: 180,
				setup: function (editor) {
					editor.on('init', function () {
						// Com'era il testo prima di toccarlo, già riscritto dall'editor: serve all'avviso di uscita
						if (item.initialText === undefined) {
							item.initialText = comparableText(item);
						}
						editor.getBody().setAttribute('aria-label', textarea.labels.length ? textarea.labels[0].textContent : '');
					});
					editor.on('change keyup input undo redo', function () {
						editor.save();
						refreshItem(item);
					});
				}
			},
			quicktags: { buttons: 'strong,em,link,ul,ol,li' },
			mediaButtons: false
		});
	}

	function removeEditor(item) {
		window.clearTimeout(item.editorTimer);
		if (item.hasEditor) {
			window.wp.editor.remove(part(item, 'text').id);
			item.hasEditor = false;
		}
	}

	function isOpen(item) {
		return part(item, 'toggle').getAttribute('aria-expanded') === 'true';
	}

	function setOpen(item, open) {
		part(item, 'toggle').setAttribute('aria-expanded', open ? 'true' : 'false');
		part(item, 'body').hidden = !open;
		if (open) {
			createEditor(item);
		}
	}

	// Dopo uno spostamento, con un'attesa: premendo più volte «su» l'editor verrebbe tolto mentre si sta ancora creando,
	// e TinyMCE andrebbe in errore portandosi via il fuoco del pulsante
	function recreateEditor(item) {
		if (isOpen(item)) {
			item.editorTimer = window.setTimeout(createEditor, 400, item);
		}
	}

	function announceMove(item) {
		var list = item.parentElement;
		dirty = true;
		refreshAll();
		window.wp.a11y.speak(texts.moved.replace('%1$s', Array.prototype.indexOf.call(list.children, item) + 1).replace('%2$s', list.children.length).replace('%3$s', groupName(groupOf(item))));
	}

	function move(item, list, before) {
		removeEditor(item);
		list.insertBefore(item, before);
		recreateEditor(item);
		announceMove(item);
	}

	// Una voce ai bordi del suo gruppo passa a quello accanto
	function moveUp(item) {
		var previous = groupOf(item).previousElementSibling;
		if (item.previousElementSibling) {
			move(item, item.parentElement, item.previousElementSibling);
		} else if (previous) {
			move(item, listOf(previous), null);
		}
	}

	function moveDown(item) {
		var next = groupOf(item).nextElementSibling;
		if (item.nextElementSibling) {
			move(item, item.parentElement, item.nextElementSibling.nextElementSibling);
		} else if (next) {
			move(item, listOf(next), listOf(next).firstElementChild);
		}
	}

	function moveGroup(group, before) {
		var items = all('.forestas-accordion-item', group);
		items.forEach(removeEditor);
		groupList.insertBefore(group, before);
		items.forEach(recreateEditor);
		dirty = true;
		refreshAll();
		window.wp.a11y.speak(texts.group_moved.replace('%1$s', groups().indexOf(group) + 1).replace('%2$s', groups().length));
	}

	function newId(prefix) {
		var id;
		do {
			id = prefix + Array.prototype.map.call(window.crypto.getRandomValues(new Uint8Array(4)), function (byte) {
				return ('0' + byte.toString(16)).slice(-2);
			}).join('');
		} while (box.querySelector('[data-id="' + id + '"]'));
		return id;
	}

	function fromTemplate(model, ids) {
		var holder = document.createElement('div');
		holder.innerHTML = box.querySelector('template[data-model="' + model + '"]').innerHTML.replace(/__g?id__/g, function (key) {
			return ids[key];
		});
		return holder.firstElementChild;
	}

	function copy(button) {
		var url = button.getAttribute('data-url');
		var done = function () {
			var icon = button.querySelector('.dashicons');
			icon.classList.replace('dashicons-admin-links', 'dashicons-yes');
			window.setTimeout(function () {
				icon.classList.replace('dashicons-yes', 'dashicons-admin-links');
			}, 1500);
			window.wp.a11y.speak(texts.copied);
		};
		// Senza permesso, o fuori da https: il link da copiare a mano
		var ask = function () {
			window.prompt(texts.copy_this, url);
		};
		if (!window.navigator.clipboard) {
			ask();
			return;
		}
		window.navigator.clipboard.writeText(url).then(done, ask);
	}

	function addItem(group) {
		var item = fromTemplate('item', { __id__: newId('v'), __gid__: group.getAttribute('data-id') });
		listOf(group).appendChild(item);
		dirty = true;
		refresh(item);
		refreshAll();
		setOpen(item, true);
		part(item, 'title').focus();
		window.wp.a11y.speak(texts.added);
	}

	function removeItem(item) {
		if (hasText(currentText(item)) && !window.confirm(texts.confirm)) {
			return;
		}
		var group = groupOf(item);
		var next = item.nextElementSibling || item.previousElementSibling;
		removeEditor(item);
		item.remove();
		dirty = true;
		refreshAll();
		(next ? part(next, 'toggle') : group.querySelector('.forestas-accordion-add')).focus();
		window.wp.a11y.speak(texts.removed);
	}

	function removeGroup(group) {
		var items = all('.forestas-accordion-item', group);
		var written = items.some(function (item) {
			return part(item, 'title').value.trim() || hasText(currentText(item));
		});
		if ((written || groupPart(group, 'title').value.trim()) && !window.confirm(texts.confirm_group)) {
			return;
		}
		var next = group.nextElementSibling || group.previousElementSibling;
		items.forEach(removeEditor);
		group.remove();
		dirty = true;
		refreshAll();
		groupPart(next, 'title').focus();
		window.wp.a11y.speak(texts.group_removed);
	}

	box.querySelector('.forestas-accordion-add-group').addEventListener('click', function () {
		var group = fromTemplate('group', { __gid__: newId('g') });
		groupList.appendChild(group);
		makeSortable(group);
		dirty = true;
		refreshAll();
		groupPart(group, 'title').focus();
		window.wp.a11y.speak(texts.group_added);
	});

	groupList.addEventListener('click', function (event) {
		var button = event.target.closest('button');
		if (!button || button.closest('.forestas-accordion-item__body')) {
			return;
		}
		var item = button.closest('.forestas-accordion-item');
		var group = groupOf(button);
		var has = function (name) {
			return button.classList.contains('forestas-accordion-' + name);
		};
		if (has('add')) {
			addItem(group);
		} else if (has('item__toggle')) {
			setOpen(item, !isOpen(item));
		} else if (has('item__copy')) {
			copy(button);
		} else if (has('item__remove')) {
			removeItem(item);
		} else if (has('group__remove')) {
			removeGroup(group);
		} else if (button.getAttribute('aria-disabled') !== 'true') {
			if (has('item__up')) {
				moveUp(item);
			} else if (has('item__down')) {
				moveDown(item);
			} else if (has('group__up')) {
				moveGroup(group, group.previousElementSibling);
			} else if (has('group__down')) {
				moveGroup(group, group.nextElementSibling.nextElementSibling);
			}
			button.focus();
		}
	});

	// `change` per la posizione, che è un menu
	['input', 'change'].forEach(function (type) {
		groupList.addEventListener(type, function (event) {
			var item = event.target.closest('.forestas-accordion-item');
			dirty = true;
			if (item) {
				refreshItem(item);
			} else {
				refreshGroup(groupOf(event.target));
			}
		});
	});

	// Invio in un titolo non pubblica il contenuto
	groupList.addEventListener('keydown', function (event) {
		if (event.key === 'Enter' && event.target.matches('.forestas-accordion-item__title, .forestas-accordion-group__title')) {
			event.preventDefault();
		}
	});

	// WordPress avvisa di modifiche non salvate solo per titolo, testo e riassunto. L'anteprima invia lo stesso modulo in
	// un'altra scheda e lascia le modifiche da salvare, tranne che per le proprie bozze, che WordPress salva davvero.
	// getAttribute e non this.target: un riquadro di Impreza ha un campo che si chiama «target»
	$('#post').on('submit', function () {
		var preview = /^wp-preview/.test(this.getAttribute('target') || '');
		var ownDraft = /^(auto-)?draft$/.test($('#original_post_status').val()) && $('#post_author').val() === $('#user-id').val();
		if (!preview || ownDraft) {
			dirty = false;
			all('.forestas-accordion-item').forEach(function (item) {
				if (item.initialText !== undefined) {
					item.initialText = comparableText(item);
				}
			});
		}
	});
	window.addEventListener('beforeunload', function (event) {
		// Il testo si confronta qui: nell'editor non tutto passa da un evento, ad esempio i pulsanti della scheda «Codice»
		var changed = dirty || all('.forestas-accordion-item').some(function (item) {
			return item.initialText !== undefined && item.initialText !== comparableText(item);
		});
		if (changed) {
			event.preventDefault();
			event.returnValue = '';
		}
	});

	function makeSortable(group) {
		$(listOf(group)).sortable({
			handle: '.forestas-accordion-item__handle',
			connectWith: '.forestas-accordion-items',
			placeholder: 'forestas-accordion-placeholder',
			axis: 'y',
			start: function (event, ui) {
				removeEditor(ui.item[0]);
			},
			stop: function (event, ui) {
				recreateEditor(ui.item[0]);
				announceMove(ui.item[0]);
			}
		});
	}

	groups().forEach(makeSortable);
	all('.forestas-accordion-item').forEach(refresh);
	refreshAll();
}(window.jQuery));
