<?php
namespace Sendgo\Php;
use Sendgo\Php\Exception\SendgoException;

/** 서버 전용 이메일 API. 배열·204(null)·원본 EML(string)을 보존합니다. */
class EmailService
{
    public function __construct(private ?TokenManager $tokens = null,
        private string $baseUrl = 'https://sendgo.io', private string $apiVersion = 'v2',
        private ?string $credential = null) {}

    /** 앱 키가 아닌 이메일 전용 credential ID/password입니다. */
    public static function withCredentials(string $id, string $password, string $baseUrl = 'https://sendgo.io'): self
    { return new self(null, $baseUrl, 'v2', base64_encode($id.':'.$password)); }

    private function request(string $method, string $path, ?array $body = null, array $query = [], bool $raw = false, bool $retry = false): mixed
    {
        if ($this->apiVersion !== 'v2') throw new \InvalidArgumentException('이메일 API는 api_version=v2가 필요합니다.');
        $basic = $this->credential !== null;
        $prefix = $basic ? 'email-service' : 'email';
        $auth = $basic ? 'Basic '.$this->credential : 'Bearer '.$this->tokens->getToken();
        $url = rtrim($this->baseUrl, '/').'/api/v2/'.$prefix.'/'.$path;
        if ($query) $url .= '?'.http_build_query($query);
        $ch = curl_init($url);
        $headers = ['Authorization: '.$auth, 'Accept: application/json'];
        $options = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 60, CURLOPT_CUSTOMREQUEST => $method];
        if ($body !== null) {
            $options[CURLOPT_POSTFIELDS] = json_encode((object) $body, JSON_THROW_ON_ERROR);
            $headers[] = 'Content-Type: application/json';
        }
        $options[CURLOPT_HTTPHEADER] = $headers;
        curl_setopt_array($ch, $options);
        $bytes = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if ($bytes === false) throw new \RuntimeException('이메일 요청 실패: '.$error);
        if ($status >= 200 && $status < 300) {
            if ($raw) return $bytes;
            return $bytes === '' ? null : json_decode($bytes, true, 512, JSON_THROW_ON_ERROR);
        }
        $data = json_decode($bytes, true);
        if (!is_array($data)) $data = [];
        if (!$retry && !$basic && $status === 401 && $this->tokens->shouldRefresh($status, $data['code'] ?? null)) {
            $this->tokens->invalidate();
            return $this->request($method, $path, $body, $query, $raw, true);
        }
        throw SendgoException::fromResponse($status, $data, $path, 'v2');
    }

    /** GET /email/account */
    public function account(array $query = []): mixed
    { return $this->request('GET', 'account', null, $query, false); }

    /** POST /email/request */
    public function requestAccess(array $body = []): mixed
    { return $this->request('POST', 'request', $body, [], false); }

    /** POST /email/credentials */
    public function createCredential(array $body = []): mixed
    { return $this->request('POST', 'credentials', $body, [], false); }

    /** GET /email/credentials */
    public function credentials(array $query = []): mixed
    { return $this->request('GET', 'credentials', null, $query, false); }

    /** DELETE /email/credentials/{id} */
    public function revokeCredential(string $id): mixed
    { return $this->request('DELETE', 'credentials/'.rawurlencode($id).'', null, [], false); }

    /** GET /email/domains */
    public function domains(array $query = []): mixed
    { return $this->request('GET', 'domains', null, $query, false); }

    /** POST /email/domains */
    public function registerDomain(array $body = []): mixed
    { return $this->request('POST', 'domains', $body, [], false); }

    /** POST /email/domains/{id}/verify */
    public function verifyDomain(string $id, array $body = []): mixed
    { return $this->request('POST', 'domains/'.rawurlencode($id).'/verify', $body, [], false); }

    /** GET /email/senders */
    public function senders(array $query = []): mixed
    { return $this->request('GET', 'senders', null, $query, false); }

    /** POST /email/senders */
    public function requestSender(array $body = []): mixed
    { return $this->request('POST', 'senders', $body, [], false); }

    /** POST /email/senders/{id}/verify */
    public function verifySender(string $id, array $body = []): mixed
    { return $this->request('POST', 'senders/'.rawurlencode($id).'/verify', $body, [], false); }

    /** POST /email/recipients/verification */
    public function requestRecipientVerification(array $body = []): mixed
    { return $this->request('POST', 'recipients/verification', $body, [], false); }

    /** POST /email/recipients/check */
    public function checkRecipients(array $body = []): mixed
    { return $this->request('POST', 'recipients/check', $body, [], false); }

    /** GET /email/address-book */
    public function addressBook(array $query = []): mixed
    { return $this->request('GET', 'address-book', null, $query, false); }

    /** GET /email/sender-profiles */
    public function senderProfiles(array $query = []): mixed
    { return $this->request('GET', 'sender-profiles', null, $query, false); }

    /** POST /email/sender-profiles */
    public function createSenderProfile(array $body = []): mixed
    { return $this->request('POST', 'sender-profiles', $body, [], false); }

    /** PATCH /email/sender-profiles/{id} */
    public function updateSenderProfile(string $id, array $body = []): mixed
    { return $this->request('PATCH', 'sender-profiles/'.rawurlencode($id).'', $body, [], false); }

    /** DELETE /email/sender-profiles/{id} */
    public function deleteSenderProfile(string $id): mixed
    { return $this->request('DELETE', 'sender-profiles/'.rawurlencode($id).'', null, [], false); }

    /** POST /email/address-book/import */
    public function importAddressBook(array $body = []): mixed
    { return $this->request('POST', 'address-book/import', $body, [], false); }

    /** POST /email/address-book/preferences */
    public function updateAddressBookPreferences(array $body = []): mixed
    { return $this->request('POST', 'address-book/preferences', $body, [], false); }

    /** POST /email/send */
    public function send(array $body): mixed
    { return $this->request('POST', 'send', $body, [], false); }

    /** POST /email/quote */
    public function quote(array $body = []): mixed
    { return $this->request('POST', 'quote', $body, [], false); }

    /** GET /email/messages */
    public function messages(array $query = []): mixed
    { return $this->request('GET', 'messages', null, $query, false); }

    /** GET /email/messages/{id} */
    public function message(string $id, array $query = []): mixed
    { return $this->request('GET', 'messages/'.rawurlencode($id).'', null, $query, false); }

    /** POST /email/messages/{id}/cancel */
    public function cancelMessage(string $id, array $body = []): mixed
    { return $this->request('POST', 'messages/'.rawurlencode($id).'/cancel', $body, [], false); }

    /** GET /email/inboxes */
    public function inboxes(array $query = []): mixed
    { return $this->request('GET', 'inboxes', null, $query, false); }

    /** POST /email/inboxes */
    public function createInbox(array $body = []): mixed
    { return $this->request('POST', 'inboxes', $body, [], false); }

    /** PATCH /email/inboxes/{id} */
    public function updateInbox(string $id, array $body = []): mixed
    { return $this->request('PATCH', 'inboxes/'.rawurlencode($id).'', $body, [], false); }

    /** GET /email/inboxes/{id}/messages */
    public function inboxMessages(string $id, array $query = []): mixed
    { return $this->request('GET', 'inboxes/'.rawurlencode($id).'/messages', null, $query, false); }

    /** GET /email/inboxes/{id}/messages/{messageId} */
    public function inboxMessage(string $id, string $messageId, array $query = []): mixed
    { return $this->request('GET', 'inboxes/'.rawurlencode($id).'/messages/'.rawurlencode($messageId).'', null, $query, false); }

    /** GET /email/inboxes/{id}/messages/{messageId}/raw */
    public function rawMessage(string $id, string $messageId, array $query = []): mixed
    { return $this->request('GET', 'inboxes/'.rawurlencode($id).'/messages/'.rawurlencode($messageId).'/raw', null, $query, true); }

    /** DELETE /email/inboxes/{id}/messages/{messageId} */
    public function deleteInboxMessage(string $id, string $messageId): mixed
    { return $this->request('DELETE', 'inboxes/'.rawurlencode($id).'/messages/'.rawurlencode($messageId).'', null, [], false); }

    /** GET /email/templates */
    public function templates(array $query = []): mixed
    { return $this->request('GET', 'templates', null, $query, false); }

    /** GET /email/templates/{id} */
    public function template(string $id, array $query = []): mixed
    { return $this->request('GET', 'templates/'.rawurlencode($id).'', null, $query, false); }

    /** POST /email/templates */
    public function createTemplate(array $body = []): mixed
    { return $this->request('POST', 'templates', $body, [], false); }

    /** PATCH /email/templates/{id} */
    public function updateTemplate(string $id, array $body = []): mixed
    { return $this->request('PATCH', 'templates/'.rawurlencode($id).'', $body, [], false); }

    /** DELETE /email/templates/{id} */
    public function deleteTemplate(string $id): mixed
    { return $this->request('DELETE', 'templates/'.rawurlencode($id).'', null, [], false); }

    /** GET /email/contacts */
    public function contacts(array $query = []): mixed
    { return $this->request('GET', 'contacts', null, $query, false); }

    /** POST /email/contacts */
    public function saveContact(array $body = []): mixed
    { return $this->request('POST', 'contacts', $body, [], false); }

    /** POST /email/contacts/import */
    public function importContacts(array $body = []): mixed
    { return $this->request('POST', 'contacts/import', $body, [], false); }

    /** POST /email/contacts/{id}/unsubscribe */
    public function unsubscribeContact(string $id, array $body = []): mixed
    { return $this->request('POST', 'contacts/'.rawurlencode($id).'/unsubscribe', $body, [], false); }

    /** GET /email/campaigns */
    public function campaigns(array $query = []): mixed
    { return $this->request('GET', 'campaigns', null, $query, false); }

    /** POST /email/campaigns */
    public function createCampaign(array $body = []): mixed
    { return $this->request('POST', 'campaigns', $body, [], false); }

    /** GET /email/campaigns/{id} */
    public function campaign(string $id, array $query = []): mixed
    { return $this->request('GET', 'campaigns/'.rawurlencode($id).'', null, $query, false); }

    /** POST /email/campaigns/{id}/quote */
    public function quoteCampaign(string $id, array $body = []): mixed
    { return $this->request('POST', 'campaigns/'.rawurlencode($id).'/quote', $body, [], false); }

    /** POST /email/campaigns/{id}/send */
    public function sendCampaign(string $id, array $body = []): mixed
    { return $this->request('POST', 'campaigns/'.rawurlencode($id).'/send', $body, [], false); }

    /** POST /email/campaigns/{id}/cancel */
    public function cancelCampaign(string $id, array $body = []): mixed
    { return $this->request('POST', 'campaigns/'.rawurlencode($id).'/cancel', $body, [], false); }

    /** GET /email/auth */
    public function auth(array $query = []): mixed
    { return $this->request('GET', 'auth', null, $query, false); }
}
