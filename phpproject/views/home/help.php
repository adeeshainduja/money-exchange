<?php
$pageTitle = 'Help & Support';
$headerIcon = 'bi-question-circle-fill';
$headerBadgeClass = 'badge-gray';
?>

<section class="fade-up-dash delay-1">
  <h2 class="form-title-custom mb-2">Help & Customer Support</h2>
  <p class="form-subtitle-custom mb-4 text-white-50">
    Need assistance with your deposit, withdrawal, or trading account? We are here to help 24/7.
  </p>
</section>

<div class="row g-4 fade-up-dash delay-2">
  <!-- Contact Info Cards -->
  <div class="col-lg-4 col-12">
    <div class="stat-card p-4 mb-4">
      <div class="d-flex align-items-center mb-3">
        <div class="stat-icon-wrapper icon-deposit me-3">
          <i class="bi bi-chat-dots-fill"></i>
        </div>
        <div>
          <h4 class="text-white mb-0 fs-5">Live WhatsApp</h4>
          <span class="text-success small">Instant Agent Response</span>
        </div>
      </div>
      <p class="text-white-50 small mb-3">Chat with our senior treasury operator for immediate deposit and withdrawal processing.</p>
      <a href="https://wa.me/94770000000" target="_blank" class="btn btn-pill btn-pill-danger w-100 btn-sm">Start WhatsApp Chat</a>
    </div>

    <div class="stat-card p-4">
      <div class="d-flex align-items-center mb-3">
        <div class="stat-icon-wrapper icon-balance me-3">
          <i class="bi bi-envelope-fill"></i>
        </div>
        <div>
          <h4 class="text-white mb-0 fs-5">Email Support</h4>
          <span class="text-white-50 small">Official Inquiries</span>
        </div>
      </div>
      <p class="text-white-50 small mb-3">Send verification documents or transaction escalations directly to our compliance desk.</p>
      <a href="mailto:news@bglcapitalcorporation.com" class="btn btn-outline-light w-100 btn-sm" style="border-radius: 50px;">news@bglcapitalcorporation.com</a>
    </div>
  </div>

  <!-- Frequently Asked Questions -->
  <div class="col-lg-8 col-12">
    <div class="bank-details-wrapper p-4">
      <h3 class="text-white mb-4 fs-4">Frequently Asked Questions</h3>

      <div class="accordion accordion-flush" id="faqAccordion">
        <div class="accordion-item mb-3" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 8px;">
          <h2 class="accordion-header">
            <button class="accordion-button collapsed text-white" type="button" data-bs-toggle="collapse" data-bs-target="#faq1" style="background: transparent;">
              How long does a local deposit take to reflect in my XM account?
            </button>
          </h2>
          <div id="faq1" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
            <div class="accordion-body text-white-50">
              Once you submit your deposit request with the bank payment slip screenshot, our operators verify the funds in our receiving bank account and credit your XM account within 15 to 30 minutes during normal market hours.
            </div>
          </div>
        </div>

        <div class="accordion-item mb-3" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 8px;">
          <h2 class="accordion-header">
            <button class="accordion-button collapsed text-white" type="button" data-bs-toggle="collapse" data-bs-target="#faq2" style="background: transparent;">
              What are the minimum and maximum deposit limits?
            </button>
          </h2>
          <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
            <div class="accordion-body text-white-50">
              For XM Local Depositor, the minimum deposit is LKR 1,500.00 and the maximum per single transfer is LKR 5,000,000.00. For USDT crypto deposits, minimum is equivalent to $20 USD.
            </div>
          </div>
        </div>

        <div class="accordion-item mb-3" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 8px;">
          <h2 class="accordion-header">
            <button class="accordion-button collapsed text-white" type="button" data-bs-toggle="collapse" data-bs-target="#faq3" style="background: transparent;">
              How do I earn Star Loyalty Points?
            </button>
          </h2>
          <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
            <div class="accordion-body text-white-50">
              Star Loyalty Points are automatically awarded every time a deposit or withdrawal order is approved. When your balance reaches 5,000 or 10,000 points, you can redeem them for cash back or direct USD credit to your XM account.
            </div>
          </div>
        </div>

        <div class="accordion-item" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); border-radius: 8px;">
          <h2 class="accordion-header">
            <button class="accordion-button collapsed text-white" type="button" data-bs-toggle="collapse" data-bs-target="#faq4" style="background: transparent;">
              Can I withdraw funds to a bank account registered in someone else's name?
            </button>
          </h2>
          <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
            <div class="accordion-body text-white-50">
              No. In compliance with strict AML and regulatory rules, withdrawal bank accounts must belong to the verified customer name registered on the BGL Capital portal. Third-party payouts are strictly rejected.
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
