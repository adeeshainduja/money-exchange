<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\ApiException;
use App\Core\Auth;
use App\Core\Clock;
use App\Core\Db;
use App\Core\Request;
use App\Core\Upload;
use App\Core\Validator;

final class KycController
{
    public function details(Request $r): array
    {
        $u = Db::row(
            'SELECT FName, LName, MobileNumber, NIC, country, language, dob, addressNo, Street, city_town, Zipcode
             FROM regCustomers WHERE customerID = ?',
            [$r->user['customerID']]
        );
        return [
            'firstName' => $u['FName'],
            'lastName' => $u['LName'],
            'mobileNumber' => $u['MobileNumber'],
            'nic' => $u['NIC'],
            'country' => $u['country'],
            'language' => $u['language'],
            'dateOfBirth' => Clock::d($u['dob']),
            'addressNo' => $u['addressNo'],
            'street' => $u['Street'],
            'cityTown' => $u['city_town'],
            'zipCode' => $u['Zipcode'],
        ];
    }

    public function saveDetails(Request $r): array
    {
        $stage = (int) $r->user['RegistrationStage'];
        if ($stage < 2) {
            throw ApiException::forbidden('REGISTRATION_INCOMPLETE', 'Verify your email first', ['nextStep' => 'VERIFY_EMAIL']);
        }
        $in = Validator::check($r->body(), [
            'firstName' => 'required|max:100',
            'lastName' => 'required|max:100',
            'mobileNumber' => 'required',
            'nic' => 'required|max:150',
            'country' => 'max:150',
            'language' => 'max:50',
            'dateOfBirth' => 'date',
            'addressNo' => 'max:200',
            'street' => 'max:200',
            'cityTown' => 'max:150',
            'zipCode' => 'max:150',
        ]);

        // regCustomers.MobileNumber is an int column: keep the 9 national digits (e.g. 0771234567 -> 771234567).
        $digits = preg_replace('/\D+/', '', (string) $in['mobileNumber']);
        if (str_starts_with($digits, '94') && strlen($digits) === 11) {
            $digits = substr($digits, 2);
        }
        $digits = ltrim($digits, '0');
        if (strlen($digits) < 7 || strlen($digits) > 9) {
            throw ApiException::validation(['mobileNumber' => 'Enter a valid mobile number']);
        }

        Db::update('regCustomers', [
            'FName' => $in['firstName'],
            'LName' => $in['lastName'],
            'MobileNumber' => (int) $digits,
            'NIC' => $in['nic'],
            'country' => $in['country'],
            'language' => $in['language'],
            'dob' => $in['dateOfBirth'],
            'addressNo' => $in['addressNo'],
            'Street' => $in['street'],
            'city_town' => $in['cityTown'],
            'Zipcode' => $in['zipCode'],
            'RegistrationStage' => max($stage, 3),
        ], 'customerID', $r->user['customerID']);

        $newStage = max($stage, 3);
        return ['registrationStage' => $newStage, 'nextStep' => Auth::nextStep(['RegistrationStage' => $newStage, 'customerPosition' => $r->user['customerPosition']])];
    }

    public function documents(Request $r): array
    {
        $stage = (int) $r->user['RegistrationStage'];
        if ($stage < 3) {
            throw ApiException::forbidden('REGISTRATION_INCOMPLETE', 'Save your personal details first', ['nextStep' => Auth::nextStep($r->user)]);
        }
        $cid = (int) $r->user['customerID'];
        $front = Upload::save($r->file('front'), 'kyc', 'front', 'Front');
        try {
            $back = Upload::save($r->file('back'), 'kyc', 'back', 'Back');
        } catch (\Throwable $e) {
            Upload::discard($front['path']);
            throw $e;
        }

        try {
            Db::begin();
            foreach ([$front, $back] as $f) {
                Db::insert('verificationdata', [
                    'customerID' => $cid,
                    'verificationDataType' => $f['mime'],
                    'fileName' => $f['name'],
                    'filePath' => $f['path'],
                    'filesize' => (string) $f['size'],
                ]);
            }
            Db::update('regCustomers', ['RegistrationStage' => 4], 'customerID', $cid);
            Db::commit();
        } catch (\Throwable $e) {
            Db::rollBack();
            Upload::discard($front['path']);
            Upload::discard($back['path']);
            throw $e;
        }

        $user = ['RegistrationStage' => 4, 'customerPosition' => $r->user['customerPosition']];
        return ['registrationStage' => 4, 'nextStep' => Auth::nextStep($user)];
    }

    public function status(Request $r): array
    {
        $u = $r->user;
        return [
            'registrationStage' => (int) $u['RegistrationStage'],
            'customerPosition' => (int) $u['customerPosition'],
            'approved' => (int) $u['RegistrationStage'] === 4 && (int) $u['customerPosition'] === 2,
            'nextStep' => Auth::nextStep($u),
        ];
    }
}
