<?php
declare(strict_types=1);

class EnquiryHandler
{
    public static function processSubmission(string $enquiryType = 'contact', bool $requireConsent = false): array
    {
        Csrf::verifyOrFail();

        $fullName        = Validator::cleanString($_POST['full_name'] ?? '', 140);
        $mobile          = Validator::cleanString($_POST['mobile'] ?? '', 30);
        $email           = Validator::cleanString($_POST['email'] ?? '', 150);
        $companyName     = Validator::cleanString($_POST['company_name'] ?? '', 160);
        $city            = Validator::cleanString($_POST['city'] ?? 'Nashik', 100);
        $productId       = !empty($_POST['product_id']) && ctype_digit((string) $_POST['product_id']) ? (int) $_POST['product_id'] : null;
        $serviceId       = !empty($_POST['service_id']) && ctype_digit((string) $_POST['service_id']) ? (int) $_POST['service_id'] : null;
        $buildingType    = Validator::cleanString($_POST['building_type'] ?? '', 100);
        $numberOfFloors  = Validator::cleanString($_POST['number_of_floors'] ?? '', 40);
        $requirementType = Validator::cleanString($_POST['requirement_type'] ?? '', 80);
        $message         = Validator::cleanString($_POST['message'] ?? '', 3000);
        $sourcePage      = Validator::cleanString($_POST['source_page'] ?? $enquiryType, 120);
        $consent         = !empty($_POST['consent']);

        $errors = [];
        if ($fullName === '' || mb_strlen($fullName) < 2) {
            $errors[] = 'Please enter your full name.';
        }
        if (!Validator::isValidPhone($mobile)) {
            $errors[] = 'Please enter a valid 10 to 15 digit mobile number.';
        }
        if (!Validator::isValidEmail($email)) {
            $errors[] = 'Please enter a valid email address.';
        }
        if ($city === '') {
            $errors[] = 'Please enter your city.';
        }
        if ($message === '' || mb_strlen($message) < 5) {
            $errors[] = 'Please enter details about your enquiry or project.';
        }
        if ($requireConsent && !$consent) {
            $errors[] = 'Please accept the consent checkbox so we can contact you regarding your quotation.';
        }

        // Verify product/service foreign keys if supplied
        if ($productId !== null) {
            $exists = Database::fetchColumn('SELECT COUNT(*) FROM products WHERE id = ?', [$productId]);
            if ((int) $exists === 0) {
                $productId = null;
            }
        }
        if ($serviceId !== null) {
            $exists = Database::fetchColumn('SELECT COUNT(*) FROM services WHERE id = ?', [$serviceId]);
            if ((int) $exists === 0) {
                $serviceId = null;
            }
        }

        // Optional attachment upload
        $attachmentPath = null;
        if (!empty($_FILES['attachment']) && ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $upload = Uploader::uploadDocument($_FILES['attachment']);
            if (!$upload['success']) {
                $errors[] = $upload['message'];
            } else {
                $attachmentPath = $upload['path'];
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors, 'message' => implode(' ', $errors)];
        }

        $refId = Helpers::generateReferenceId();
        $enquiryId = Database::insert(
            'INSERT INTO enquiries
             (reference_id, full_name, mobile, email, company_name, city, product_id, service_id, enquiry_type, building_type, number_of_floors, requirement_type, message, attachment_path, source_page, status, consent_given, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "New", ?, ?)',
            [
                $refId,
                $fullName,
                $mobile,
                $email,
                $companyName !== '' ? $companyName : null,
                $city,
                $productId,
                $serviceId,
                $enquiryType,
                $buildingType !== '' ? $buildingType : null,
                $numberOfFloors !== '' ? $numberOfFloors : null,
                $requirementType !== '' ? $requirementType : null,
                $message,
                $attachmentPath,
                $sourcePage,
                $requireConsent ? ($consent ? 1 : 0) : 1,
                Helpers::clientIp(),
            ]
        );

        Database::insert(
            'INSERT INTO enquiry_activities (enquiry_id, admin_user_id, action, details) VALUES (?, NULL, "Enquiry Created", ?)',
            [$enquiryId, 'Submitted from ' . $sourcePage]
        );

        // Send email notifications if configured
        $productName = $productId ? (string) Database::fetchColumn('SELECT name FROM products WHERE id = ?', [$productId]) : 'Not specified';
        $serviceName = $serviceId ? (string) Database::fetchColumn('SELECT name FROM services WHERE id = ?', [$serviceId]) : 'Not specified';

        $vars = [
            'reference_id' => $refId,
            'full_name'    => $fullName,
            'mobile'       => $mobile,
            'email'        => $email,
            'city'         => $city,
            'product_name' => $productName ?: 'Not specified',
            'service_name' => $serviceName ?: 'Not specified',
            'message'      => $message,
        ];

        $recipient = Settings::get('enquiry_recipient_email', Settings::get('contact_email', 'contact@brotherselevator.com'));
        if ($recipient !== '') {
            Mailer::sendTemplate('enquiry_admin_notification', $recipient, $vars, $email);
        }
        Mailer::sendTemplate('enquiry_customer_confirmation', $email, $vars);

        return [
            'success'      => true,
            'reference_id' => $refId,
            'enquiry_id'   => $enquiryId,
            'message'      => "Thank you, {$fullName}! Your enquiry has been received. Reference ID: {$refId}. Our team will contact you shortly.",
        ];
    }
}
