<?php
namespace Controllers;

use Core\Controller;
use Core\Database;
use Core\Mailer;
use Core\Auth;
use Core\Validator;
use Models\Customer;
use PDO;

class AuthController extends Controller {

    public function login(): void {
        if (Auth::check()) {
            $user = Auth::user();
            $this->routeByStage($user);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['User'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($email) || empty($password)) {
                $this->render('auth/login', ['error' => 'Please provide both email and password.'], 'auth');
                return;
            }

            $customer = Customer::findByEmail($email);

            if (!$customer || !password_verify($password, $customer['password'])) {
                $this->render('auth/login', ['error' => 'Invalid email or password.'], 'auth');
                return;
            }

            if (!empty($customer['is_block'])) {
                $this->render('auth/login', ['error' => 'Your account has been suspended. Please contact support.'], 'auth');
                return;
            }

            Auth::login($customer);
            $this->routeByStage($customer);
            return;
        }

        $this->render('auth/login', [], 'auth');
    }

    public function register(): void {
        if (Auth::check()) {
            $this->redirect('/home/dashboard');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $security = require __DIR__ . '/../config/security.php';

            // reCAPTCHA validation
            if (empty($security['bypass_recaptcha'])) {
                $recaptchaResponse = $_POST['g-recaptcha-response'] ?? '';
                $verifyUrl = "https://www.google.com/recaptcha/api/siteverify?secret=" . urlencode($security['recaptcha_secret']) . "&response=" . urlencode($recaptchaResponse);
                $verifyResult = json_decode(@file_get_contents($verifyUrl), true);
                if (!$verifyResult || empty($verifyResult['success'])) {
                    $this->render('auth/register', ['error' => 'reCAPTCHA verification failed. Please try again.'], 'auth');
                    return;
                }
            }

            $fname = trim($_POST['FName'] ?? '');
            $lname = trim($_POST['LName'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['Password'] ?? '';
            $confirmPassword = $_POST['ConfirmPassword'] ?? '';

            if (empty($fname) || empty($lname) || empty($email) || empty($password)) {
                $this->render('auth/register', ['error' => 'All fields are required.'], 'auth');
                return;
            }

            if ($password !== $confirmPassword) {
                $this->render('auth/register', ['error' => 'Passwords do not match.'], 'auth');
                return;
            }

            if (strlen($password) < 6) {
                $this->render('auth/register', ['error' => 'Password must be at least 6 characters long.'], 'auth');
                return;
            }

            if (Customer::findByEmail($email)) {
                $this->render('auth/register', ['error' => 'An account with this email already exists.'], 'auth');
                return;
            }

            $otp = (string)random_int(100000, 999999);
            $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
            $referralId = $_SESSION['affiliater'] ?? null;

            $newCustomerId = Customer::insert([
                'fname'                   => $fname,
                'lname'                   => $lname,
                'email'                   => $email,
                'password'                => $hashedPassword,
                'customer_position'       => 1, // Pending
                'registration_stage'      => 1, // Stage 1: Email verify
                'email_verification_code' => $otp,
                'refer_manager_id'        => $referralId,
                'agree_to_terms'          => 1,
            ]);

            $customer = Customer::find($newCustomerId);
            Auth::login($customer);

            // Send 6-digit OTP email
            Mailer::send($email, 'Email Verification - BGL CAPITAL', 'email_verification', ['verificationcode' => $otp]);

            $this->redirect('/auth/email-confirmation');
            return;
        }

        $this->render('auth/register', [], 'auth');
    }

    public function emailConfirmation(): void {
        if (!Auth::check()) {
            $this->redirect('/auth/login');
            return;
        }

        $user = Auth::user();
        if ((int)$user['registration_stage'] > 1) {
            $this->routeByStage($user);
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $otp = trim($_POST['otpcode'] ?? '');
            $customerId = Auth::id();

            $db = Database::getConnection();
            $stmt = $db->prepare("SELECT customer_id FROM reg_customers WHERE customer_id = ? AND email_verification_code = ? LIMIT 1");
            $stmt->execute([$customerId, $otp]);

            if ($stmt->fetch()) {
                $db->prepare("
                    UPDATE reg_customers 
                    SET email_verification_status = 1, email_verify_date = NOW(), registration_stage = 2 
                    WHERE customer_id = ?
                ")->execute([$customerId]);

                $_SESSION['flash_success'] = 'Email verified successfully!';
                $this->redirect('/auth/kyc-process');
                return;
            }

            $this->render('auth/email_verify', ['error' => 'Invalid or expired OTP code. Please check your email or click Resend.'], 'auth');
            return;
        }

        $this->render('auth/email_verify', [], 'auth');
    }

    public function resendCode(): void {
        if (!Auth::check()) {
            $this->redirect('/auth/login');
            return;
        }

        $user = Auth::user();
        $otp = (string)random_int(100000, 999999);

        Customer::update($user['customer_id'], [
            'email_verification_code' => $otp
        ]);

        Mailer::send($user['email'], 'Email Verification - BGL CAPITAL', 'email_verification', ['verificationcode' => $otp]);

        $_SESSION['flash_success'] = 'A new 6-digit verification code has been sent to ' . $user['email'];
        $this->redirect('/auth/email-confirmation');
    }

    public function kycProcess(): void {
        if (!Auth::check()) {
            $this->redirect('/auth/login');
            return;
        }

        $user = Auth::user();
        if ((int)$user['registration_stage'] < 2) {
            $this->redirect('/auth/email-confirmation');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $nic = trim($_POST['nic'] ?? '');
            $mobile = trim($_POST['mobile_number'] ?? '');
            $dob = $_POST['dob'] ?? null;
            $country = trim($_POST['country'] ?? 'Sri Lanka');
            $addressNo = trim($_POST['address_no'] ?? '');
            $street = trim($_POST['street'] ?? '');
            $city = trim($_POST['city_town'] ?? '');
            $zipcode = trim($_POST['zipcode'] ?? '');

            if (empty($nic) || empty($mobile) || empty($dob) || empty($city)) {
                $this->render('auth/kyc_process', ['error' => 'Please fill in all required fields.', 'user' => $user], 'auth');
                return;
            }

            Customer::update($user['customer_id'], [
                'nic'                => $nic,
                'mobile_number'      => $mobile,
                'dob'                => $dob,
                'country'            => $country,
                'address_no'         => $addressNo,
                'street'             => $street,
                'city_town'          => $city,
                'zipcode'            => $zipcode,
                'registration_stage' => 3
            ]);

            $_SESSION['flash_success'] = 'KYC details submitted! Please upload your identity documents.';
            $this->redirect('/auth/upload-documents');
            return;
        }

        $this->render('auth/kyc_process', ['user' => $user], 'auth');
    }

    public function uploadDocuments(): void {
        if (!Auth::check()) {
            $this->redirect('/auth/login');
            return;
        }

        $user = Auth::user();
        if ((int)$user['registration_stage'] < 3) {
            $this->redirect('/auth/kyc-process');
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $validator = new Validator();
            $err1 = $validator->validateFile($_FILES['customFile1'] ?? []);
            $err2 = $validator->validateFile($_FILES['customFile2'] ?? []);

            if ($err1 || $err2) {
                $this->render('auth/upload_docs', ['error' => $err1 ?: $err2], 'auth');
                return;
            }

            $targetDir = __DIR__ . '/../public/uploads/identity/';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            $frontExt = pathinfo($_FILES['customFile1']['name'], PATHINFO_EXTENSION);
            $backExt  = pathinfo($_FILES['customFile2']['name'], PATHINFO_EXTENSION);

            $frontName = date('YmdHisv') . '_front.' . $frontExt;
            $backName  = date('YmdHisv') . '_back.' . $backExt;

            $frontPath = $targetDir . $frontName;
            $backPath  = $targetDir . $backName;

            move_uploaded_file($_FILES['customFile1']['tmp_name'], $frontPath);
            move_uploaded_file($_FILES['customFile2']['tmp_name'], $backPath);

            $db = Database::getConnection();
            $stmt = $db->prepare("
                INSERT INTO verification_data (customer_id, verification_data_type, file_name, file_path, file_size, doc_side)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$user['customer_id'], mime_content_type($frontPath), $frontName, '/uploads/identity/' . $frontName, $_FILES['customFile1']['size'], 'front']);
            $stmt->execute([$user['customer_id'], mime_content_type($backPath), $backName, '/uploads/identity/' . $backName, $_FILES['customFile2']['size'], 'back']);

            Customer::update($user['customer_id'], [
                'registration_stage' => 4
            ]);

            $this->redirect('/home/pending');
            return;
        }

        $this->render('auth/upload_docs', [], 'auth');
    }

    public function checkApproval(): void {
        $customerId = Auth::id();
        if (!$customerId) {
            $this->json(['result' => false]);
            return;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT customer_position, registration_stage FROM reg_customers WHERE customer_id = ?");
        $stmt->execute([$customerId]);
        $row = $stmt->fetch();

        $approved = ($row && (int)$row['registration_stage'] === 4 && (int)$row['customer_position'] === 2);
        $this->json(['result' => $approved]);
    }

    public function forgotPassword(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $email = trim($_POST['email'] ?? '');
            $customer = Customer::findByEmail($email);

            if ($customer) {
                $otp = (string)random_int(100000, 999999);
                $db = Database::getConnection();
                $stmt = $db->prepare("
                    INSERT INTO forget_passwords (customer_id, email, new_email_code, created_at, expires_at)
                    VALUES (?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 15 MINUTE))
                ");
                $stmt->execute([$customer['customer_id'], $email, $otp]);

                Mailer::send($email, 'Password Reset Code - BGL Capital', 'password_reset', ['resetcode' => $otp]);
                $_SESSION['reset_email'] = $email;
                $this->redirect('/auth/new-password');
                return;
            }

            $this->render('auth/forgot_password', ['error' => 'No account found with that email address.'], 'auth');
            return;
        }

        $this->render('auth/forgot_password', [], 'auth');
    }

    public function newPassword(): void {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $otp = trim($_POST['otp'] ?? '');
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            $email = $_SESSION['reset_email'] ?? '';

            if (empty($otp) || empty($newPassword)) {
                $this->render('auth/new_password', ['error' => 'All fields are required.'], 'auth');
                return;
            }

            if ($newPassword !== $confirmPassword) {
                $this->render('auth/new_password', ['error' => 'Passwords do not match.'], 'auth');
                return;
            }

            $db = Database::getConnection();
            $stmt = $db->prepare("
                SELECT fp.*, rc.customer_id 
                FROM forget_passwords fp
                JOIN reg_customers rc ON fp.customer_id = rc.customer_id
                WHERE fp.new_email_code = ? AND (fp.email = ? OR ? = '') AND fp.created_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
                ORDER BY fp.ps_id DESC LIMIT 1
            ");
            $stmt->execute([$otp, $email, $email]);
            $resetRecord = $stmt->fetch();

            if (!$resetRecord) {
                $this->render('auth/new_password', ['error' => 'Invalid or expired OTP code.'], 'auth');
                return;
            }

            $hashed = password_hash($newPassword, PASSWORD_BCRYPT, ['cost' => 12]);
            Customer::update($resetRecord['customer_id'], ['password' => $hashed]);

            // Cleanup OTP records
            $db->prepare("DELETE FROM forget_passwords WHERE customer_id = ?")->execute([$resetRecord['customer_id']]);

            Mailer::send($resetRecord['email'], 'Password Successfully Changed - BGL Capital', 'password_changed', []);

            $_SESSION['flash_success'] = 'Password successfully updated! Please sign in.';
            $this->redirect('/auth/login');
            return;
        }

        $this->render('auth/new_password', [], 'auth');
    }

    public function referralRedirect(): void {
        $refId = (int)($_GET['r'] ?? 0);
        if ($refId > 0) {
            $_SESSION['affiliater'] = $refId;
            $db = Database::getConnection();
            $stmt = $db->prepare("
                INSERT INTO link_clicks (link_url, click_count, refer_mgt_id, click_date, click_month, click_year)
                VALUES (?, 1, ?, CURDATE(), MONTH(CURDATE()), YEAR(CURDATE()))
            ");
            $stmt->execute(["/auth/rf?r=" . $refId, $refId]);
        }
        $this->redirect('/auth/register');
    }

    public function logout(): void {
        Auth::logout();
        $this->redirect('/auth/login');
    }

    private function routeByStage(?array $user): void {
        if (!$user) {
            $this->redirect('/auth/login');
            return;
        }

        switch ((int)$user['registration_stage']) {
            case 1:
                $this->redirect('/auth/email-confirmation');
                break;
            case 2:
                $this->redirect('/auth/kyc-process');
                break;
            case 3:
                $this->redirect('/auth/upload-documents');
                break;
            case 4:
                if ((int)$user['customer_position'] === 2) {
                    $this->redirect('/home/dashboard');
                } else {
                    $this->redirect('/home/pending');
                }
                break;
            default:
                $this->redirect('/home/dashboard');
        }
    }
}
