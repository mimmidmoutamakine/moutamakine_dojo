import './bootstrap';
import Alpine from 'alpinejs';
import Persist from '@alpinejs/persist';
import Focus from '@alpinejs/focus';
import Collapse from '@alpinejs/collapse';

Alpine.plugin(Persist);
Alpine.plugin(Focus);
Alpine.plugin(Collapse);

window.Alpine = Alpine;
Alpine.start();

