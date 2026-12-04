import './sweetalert-confirm.js';
import './sweetalert-toast.js';
import './exam-timer.js';
import './mode-ujian-room.js';
import './exam-content-protection.js';
import './exam-stress-test.js';
import './exam-scratchpad.js';
import './charts.js';
import './audio-mode-player.js';
import './planner-kanban.js';
import './login-parallax.js';

document.addEventListener('livewire:navigated', () => {
    window.scrollTo({ top: 0, behavior: 'instant' });
});
