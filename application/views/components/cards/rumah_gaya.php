<?php /* Gaya kartu rumah. Dipakai cards/rumah.php dan jalur cadangan browser di pages/perumahan/cari_rumah.php. */ ?>
<style>
  .perum-card-hover {
    z-index: 10;
  }
  .perum-card-hover:hover {
    z-index: 50;
  }
  .hover-scale-img-box {
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    z-index: 10;
  }
  .hover-scale-img-box:hover {
    transform: scale(1.12) translateY(-4px);
    z-index: 50;
    box-shadow: 0 12px 24px rgba(15, 42, 48, 0.14);
    border-color: var(--portal-brand) !important;
  }
  .hover-scale-overlay {
    opacity: 0;
    transition: opacity 0.4s ease;
    background-color: rgba(255, 255, 255, 0.94);
    backdrop-filter: blur(3px);
  }
  .hover-scale-img-box:hover .hover-scale-overlay {
    opacity: 1;
  }
  .hover-scale-overlay img {
    object-fit: contain;
    padding: 0.5rem;
  }
  .hover-scale-badge {
    transition: opacity 0.3s ease;
  }
  .hover-scale-img-box:hover .hover-scale-badge {
    opacity: 0;
  }
</style>
