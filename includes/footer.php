<?php // includes/footer.php ?>
<!-- ===== FOOTER ===== -->
<footer class="footer mt-auto">
    <div class="footer-top">
        <div class="container">
            <div class="row g-4">
                <!-- Brand -->
                <div class="col-lg-4 col-md-6">
                    <div class="footer-brand mb-3">
                        <i class="bi bi-briefcase-fill me-2 text-warning fs-4"></i>
                        <span class="fs-4 fw-bold text-white">Recruit<span class="text-warning">Pro</span></span>
                    </div>
                    <p class="text-light opacity-75 small">
                        Nền tảng tuyển dụng trực tuyến hàng đầu Việt Nam. Kết nối nhà tuyển dụng với ứng viên tài năng một cách hiệu quả và nhanh chóng.
                    </p>
                    <div class="social-links mt-3">
                        <a href="#" class="social-link"><i class="bi bi-facebook"></i></a>
                        <a href="#" class="social-link"><i class="bi bi-linkedin"></i></a>
                        <a href="#" class="social-link"><i class="bi bi-youtube"></i></a>
                        <a href="#" class="social-link"><i class="bi bi-twitter-x"></i></a>
                    </div>
                </div>

                <!-- Links ứng viên -->
                <div class="col-lg-2 col-md-6">
                    <h6 class="footer-heading">Ứng viên</h6>
                    <ul class="footer-links">
                        <li><a href="<?= BASE_URL ?>/views/home/jobs.php">Tìm việc làm</a></li>
                        <li><a href="<?= BASE_URL ?>/views/auth/register.php?role=applicant">Tạo hồ sơ</a></li>
                        <li><a href="<?= BASE_URL ?>/views/applicant/applications.php">Đơn ứng tuyển</a></li>
                        <li><a href="#">Gợi ý nghề nghiệp</a></li>
                    </ul>
                </div>

                <!-- Links doanh nghiệp -->
                <div class="col-lg-2 col-md-6">
                    <h6 class="footer-heading">Doanh nghiệp</h6>
                    <ul class="footer-links">
                        <li><a href="<?= BASE_URL ?>/views/auth/register.php?role=company">Đăng ký tuyển dụng</a></li>
                        <li><a href="<?= BASE_URL ?>/views/company/jobs.php">Quản lý tin đăng</a></li>
                        <li><a href="<?= BASE_URL ?>/views/home/companies.php">Danh sách công ty</a></li>
                        <li><a href="#">Tìm ứng viên</a></li>
                    </ul>
                </div>

                <!-- Thông tin liên hệ -->
                <div class="col-lg-4 col-md-6">
                    <h6 class="footer-heading">Liên hệ</h6>
                    <ul class="footer-contact">
                        <li><i class="bi bi-geo-alt-fill text-warning me-2"></i>123 Nguyễn Văn Linh, Q.7, TP.HCM</li>
                        <li><i class="bi bi-telephone-fill text-warning me-2"></i>1800 6820</li>
                        <li><i class="bi bi-envelope-fill text-warning me-2"></i>support@recruitpro.vn</li>
                        <li><i class="bi bi-clock-fill text-warning me-2"></i>T2-T6: 8:00 - 17:30</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0 small text-light opacity-75">
                        &copy; <?= date('Y') ?> RecruitPro. All rights reserved.
                    </p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="#" class="footer-bottom-link">Điều khoản sử dụng</a>
                    <a href="#" class="footer-bottom-link ms-3">Chính sách bảo mật</a>
                    <a href="#" class="footer-bottom-link ms-3">Trợ giúp</a>
                </div>
            </div>
        </div>
    </div>
</footer>

<!-- Back to top -->
<button class="btn-back-to-top" id="backToTop" title="Lên đầu trang">
    <i class="bi bi-arrow-up"></i>
</button>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<!-- Custom JS -->
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<?php if (isset($extraJs)) echo $extraJs; ?>
</body>
</html>
