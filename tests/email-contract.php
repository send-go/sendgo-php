<?php
// 로컬 모의 서버 전용.
spl_autoload_register(function($class) { $prefix='Sendgo\\Php\\'; if(str_starts_with($class,$prefix)) require __DIR__.'/../src/'.str_replace('\\','/',substr($class,strlen($prefix))).'.php'; });
$url=getenv('SENDGO_TEST_URL');if(!$url) throw new Exception('SENDGO_TEST_URL required');
$email=(new \Sendgo\Php\Sendgo(['access_key'=>'ak','secret_key'=>'sk','api_version'=>'v2','url'=>$url]))->email;
$basic=\Sendgo\Php\EmailService::withCredentials('credential','password',$url);
$body=['subject'=>'한글','enabled'=>false,'optional'=>null,'idempotency_key'=>'fixed-key','attachments'=>[['name'=>'a.txt','type'=>'text/plain','content'=>'aGk=']]];
$query=['search'=>'한글 +&','page'=>'2'];
function check($v,$n,$verb) {
 $ok=$n==='rawMessage' ? $v==="EML\r\n\x00\xff" : ($verb==='DELETE' ? $v===null : ($n==='domains' ? $v[0]['marker']==='한글' : $v['marker']==='한글'));
 if(!$ok) throw new Exception('response mismatch '.$n);
}
check($email->account($query),'account','GET');
check($email->requestAccess($body),'requestAccess','POST');
check($email->createCredential($body),'createCredential','POST');
check($email->credentials($query),'credentials','GET');
check($email->revokeCredential("id 한글+"),'revokeCredential','DELETE');
check($email->domains($query),'domains','GET');
check($email->registerDomain($body),'registerDomain','POST');
check($email->verifyDomain("id 한글+", $body),'verifyDomain','POST');
check($email->senders($query),'senders','GET');
check($email->requestSender($body),'requestSender','POST');
check($email->verifySender("id 한글+", $body),'verifySender','POST');
check($email->requestRecipientVerification($body),'requestRecipientVerification','POST');
check($email->checkRecipients($body),'checkRecipients','POST');
check($email->addressBook($query),'addressBook','GET');
check($email->senderProfiles($query),'senderProfiles','GET');
check($email->createSenderProfile($body),'createSenderProfile','POST');
check($email->updateSenderProfile("id 한글+", $body),'updateSenderProfile','PATCH');
check($email->deleteSenderProfile("id 한글+"),'deleteSenderProfile','DELETE');
check($email->importAddressBook($body),'importAddressBook','POST');
check($email->updateAddressBookPreferences($body),'updateAddressBookPreferences','POST');
check($email->send($body),'send','POST');
check($email->quote($body),'quote','POST');
check($email->messages($query),'messages','GET');
check($email->message("id 한글+", $query),'message','GET');
check($email->cancelMessage("id 한글+", $body),'cancelMessage','POST');
check($email->inboxes($query),'inboxes','GET');
check($email->createInbox($body),'createInbox','POST');
check($email->updateInbox("id 한글+", $body),'updateInbox','PATCH');
check($email->inboxMessages("id 한글+", $query),'inboxMessages','GET');
check($email->inboxMessage("id 한글+", "id 한글+", $query),'inboxMessage','GET');
check($email->rawMessage("id 한글+", "id 한글+", $query),'rawMessage','GET');
check($email->deleteInboxMessage("id 한글+", "id 한글+"),'deleteInboxMessage','DELETE');
check($email->templates($query),'templates','GET');
check($email->template("id 한글+", $query),'template','GET');
check($email->createTemplate($body),'createTemplate','POST');
check($email->updateTemplate("id 한글+", $body),'updateTemplate','PATCH');
check($email->deleteTemplate("id 한글+"),'deleteTemplate','DELETE');
check($email->contacts($query),'contacts','GET');
check($email->saveContact($body),'saveContact','POST');
check($email->importContacts($body),'importContacts','POST');
check($email->unsubscribeContact("id 한글+", $body),'unsubscribeContact','POST');
check($email->campaigns($query),'campaigns','GET');
check($email->createCampaign($body),'createCampaign','POST');
check($email->campaign("id 한글+", $query),'campaign','GET');
check($email->quoteCampaign("id 한글+", $body),'quoteCampaign','POST');
check($email->sendCampaign("id 한글+", $body),'sendCampaign','POST');
check($email->cancelCampaign("id 한글+", $body),'cancelCampaign','POST');
check($basic->domains($query),'domains','GET');
check($basic->registerDomain($body),'registerDomain','POST');
check($basic->verifyDomain("id 한글+", $body),'verifyDomain','POST');
check($basic->send($body),'send','POST');
check($basic->quote($body),'quote','POST');
check($basic->messages($query),'messages','GET');
check($basic->message("id 한글+", $query),'message','GET');
check($basic->cancelMessage("id 한글+", $body),'cancelMessage','POST');
check($basic->auth($query),'auth','GET');
check($email->messages(['mode'=>'refresh']),'messages','GET');
try { $email->messages(['mode'=>'403']);throw new Exception('missing error'); } catch (\Sendgo\Php\Exception\SendgoException $e) {if($e->getStatusCode()!==403)throw $e;}
try { $email->messages(['mode'=>'422']);throw new Exception('missing error'); } catch (\Sendgo\Php\Exception\SendgoException $e) {if($e->getStatusCode()!==422)throw $e;}
try { $email->messages(['mode'=>'429']);throw new Exception('missing error'); } catch (\Sendgo\Php\Exception\SendgoException $e) {if($e->getStatusCode()!==429)throw $e;}
try { $email->messages(['mode'=>'500']);throw new Exception('missing error'); } catch (\Sendgo\Php\Exception\SendgoException $e) {if($e->getStatusCode()!==500)throw $e;}
try { $basic->messages(['mode'=>'401']);throw new Exception('missing error'); } catch (\Sendgo\Php\Exception\SendgoException $e) {if($e->getStatusCode()!==401)throw $e;}
$c=new \Sendgo\Php\Sendgo(['access_key'=>'ak','secret_key'=>'sk','api_version'=>'v2','url'=>$url]);
if ($c->email() !== $c->email) throw new Exception('facade email');
$c->brandMessage->send(['friendTemplateUuid'=>'template','targeting'=>'O','contacts'=>[['contact'=>'01000000000']]]);
echo 'PASS email';
