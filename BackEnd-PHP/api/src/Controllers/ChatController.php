<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Clock;
use App\Core\Db;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;

/** Single global group chat; the legacy portal hard-codes these ids. */
final class ChatController
{
    private const GROUP_ID = 1234;
    private const RECEIVER_ID = 100;
    private const AFFILIATE_ID = 1234;

    public function messages(Request $r): array
    {
        $q = Validator::check($_GET, ['offset' => 'int|min:0', 'limit' => 'int|min:1|max:200']);
        $offset = $q['offset'] ?? 0;
        $limit = $q['limit'] ?? 50;
        $rows = Db::all(
            "SELECT g.gChatID, g.GroupChatID, g.senderID, c.FName, c.LName, g.chatusername, g.ChatMessege, g.sendDate,
                    g.isDelte, g.whois, g.pingchat, g.imageup, g.affilaiteID
             FROM GroupChatMessagelist g JOIN regCustomers c ON c.customerID = g.senderID
             WHERE g.isDelte IS NULL OR g.isDelte = 0
             ORDER BY g.gChatID DESC
             OFFSET $offset ROWS FETCH NEXT $limit ROWS ONLY"
        );
        return array_map([self::class, 'shape'], $rows);
    }

    public function send(Request $r): array
    {
        $in = Validator::check($r->body(), ['message' => 'required|max:2000']);
        $now = Clock::dateTime();
        $id = Db::insert('GroupChatMessagelist', [
            'affilaiteID' => self::AFFILIATE_ID,
            'ChatMessege' => $in['message'],
            'isDelte' => 0,
            'sendDate' => $now,
            'receiverID' => self::RECEIVER_ID,
            'senderID' => $r->user['customerID'],
            'GroupChatID' => self::GROUP_ID,
        ]);
        Response::ok(self::shape([
            'gChatID' => $id, 'GroupChatID' => self::GROUP_ID, 'senderID' => $r->user['customerID'],
            'FName' => $r->user['FName'], 'LName' => $r->user['LName'], 'chatusername' => null,
            'ChatMessege' => $in['message'], 'sendDate' => $now, 'isDelte' => 0, 'whois' => null,
            'pingchat' => null, 'imageup' => null, 'affilaiteID' => self::AFFILIATE_ID,
        ]), 201);
    }

    private static function shape(array $m): array
    {
        return [
            'messageId' => (int) $m['gChatID'],
            'groupChatId' => $m['GroupChatID'],
            'senderId' => (int) $m['senderID'],
            'firstName' => $m['FName'],
            'lastName' => $m['LName'],
            'chatUsername' => $m['chatusername'],
            'message' => $m['ChatMessege'],
            'sentAt' => str_replace(' ', 'T', substr((string) $m['sendDate'], 0, 19)) . '+05:30',
            'isDeleted' => (bool) $m['isDelte'],
            'whoIs' => $m['whois'],
            'pingChat' => $m['pingchat'],
            'imageUrl' => $m['imageup'],
            'affiliateId' => $m['affilaiteID'],
        ];
    }
}
