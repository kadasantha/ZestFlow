/**
 * ZestFlow - Interactive 5-Stage Repair Progress Tracker Helper
 */

const REPAIR_STAGES = [
  'Received',
  'Diagnostic',
  'Awaiting Approval',
  'In-Repair',
  'Ready for Pickup',
  'Completed'
];

/**
 * Render or update tracker component DOM for a given status string
 */
function updateTrackerUI(containerElement, currentStatus) {
  if (!containerElement) return;

  const steps = containerElement.querySelectorAll('.tracker-step');
  const progressBar = containerElement.querySelector('.tracker-line-progress');
  
  let currentIndex = REPAIR_STAGES.indexOf(currentStatus);
  if (currentIndex === -1) currentIndex = 0;

  // Calculate percentage width for progress line
  const totalStages = 5; // 5 visible primary checkpoints
  const clampedIndex = Math.min(currentIndex, totalStages - 1);
  const percentage = (clampedIndex / (totalStages - 1)) * 100;

  if (progressBar) {
    progressBar.style.width = `${percentage}%`;
  }

  steps.forEach((step, idx) => {
    step.classList.remove('completed', 'active');
    if (idx < currentIndex) {
      step.classList.add('completed');
    } else if (idx === currentIndex) {
      step.classList.add('active');
    }
  });
}
