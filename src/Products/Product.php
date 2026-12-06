<?php
/**
 * User: Kouyate Karim
 * Date: 15/12/2020
 */

namespace Kouyatekarim\Momoapi\Products;

use Kouyatekarim\Momoapi\Exceptions\MomoException;
use Kouyatekarim\Momoapi\Responses\Balance;
use Kouyatekarim\Momoapi\Responses\Token;
use Kouyatekarim\Momoapi\Responses\TransactionStatus;
use Kouyatekarim\Momoapi\Traits\Configurations;
use Kouyatekarim\Momoapi\Traits\SandboxUserProvisioning;

/**
 * Class Product
 * @package Kouyatekarim\Momoapi\Products
 */
abstract class Product
{
    use Configurations, SandboxUserProvisioning;

    const SANDBOX_BASE_URL = "https://sandbox.momodeveloper.mtn.com";

    const PRODUCTION_BASE_URL = "https://proxy.momoapi.mtn.com";

    const TOKEN_URI = "/token/";

    const BALANCE_URI = "/v1_0/account/balance";

    const ACCOUNT_HOLDER_URI = "/v1_0/accountholder";

    const API_USER_URI = "/v1_0/apiuser";

    /**
     * @var string $callbackHost
     */
    protected $callbackHost = "http://localhost:8000";

    /**
     * @var string $callbackUrl
     */
    protected $callbackUrl = "http://localhost:8000/callback";

    /**
     * @var string $environment
     */
    protected $environment = "sandbox";

    /**
     * @var string|null $baseUrl URL de l'API (déduite de l'environnement si vide)
     */
    protected $baseUrl;

    /**
     * @var string $accountHolderIdType
     */
    protected $accountHolderIdType = "msisdn";

    /**
     * Indicatif ajouté devant le numéro s'il ne commence pas déjà par lui.
     * '225' (Côte d'Ivoire) par défaut, pour rester compatible avec la v1.0.
     *
     * @var string $countryCode
     */
    protected $countryCode = "225";

    /**
     * @var string $subscriptionKey
     */
    protected $subscriptionKey;

    /**
     * @var string $xReferenceId
     */
    protected $xReferenceId;

    /**
     * @var string $apiKey
     */
    protected $apiKey;

    /**
     * @var string|Token $accessToken
     */
    protected $accessToken;

    /**
     * Product constructor.
     * @param array $options
     */
    public function __construct($options)
    {
        if (empty($options['subscriptionKey']))
            throw new \InvalidArgumentException("subscriptionKey should be specified");

        if (empty($options['xReferenceId']))
            throw new \InvalidArgumentException("xReferenceId should be specified");

        $this->setOptions($options);
    }

    /**
     * URL de l'API selon l'environnement
     *
     * @return string
     */
    public function getBaseUrl()
    {
        if ($this->baseUrl)
            return rtrim($this->baseUrl, '/');

        return $this->environment === "sandbox" ? self::SANDBOX_BASE_URL : self::PRODUCTION_BASE_URL;
    }

    abstract protected function getProductBaseUrl();

    protected abstract function transactionUrl();

    /**
     * Génère un UUID v4 (utilisé comme X-Reference-Id)
     *
     * @return string
     */
    public function getUuid()
    {
        $data = random_bytes(16);
        $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    /**
     * Numéro complet avec l'indicatif du pays
     *
     * @param string $partyId
     * @return string
     */
    public function formatPartyId($partyId)
    {
        $partyId = preg_replace('/[^0-9]/', '', (string) $partyId);

        if ($this->countryCode === '' || strpos($partyId, $this->countryCode) === 0)
            return $partyId;

        return $this->countryCode . $partyId;
    }

    /**
     * Valeur du jeton, qu'il soit passé en texte ou en objet Token
     *
     * @return string
     */
    protected function getAccessTokenValue()
    {
        if (!$this->accessToken)
            throw new \InvalidArgumentException("accessToken should be specified");

        return $this->accessToken instanceof Token ? $this->accessToken->getAccessToken() : (string) $this->accessToken;
    }

    /**
     * Envoie une requête HTTP et lève une MomoException en cas d'échec
     *
     * @param string $method
     * @param string $url
     * @param array $headers
     * @param array|null $body
     * @return \HTTP_Request2_Response
     * @throws MomoException
     */
    protected function send($method, $url, array $headers, $body = null)
    {
        $request = new \HTTP_Request2($url, $method);
        $request->setHeader($headers);

        if ($body !== null)
            $request->setBody(json_encode($body));

        try {
            $response = $request->send();
        } catch (\HTTP_Request2_Exception $exception) {
            throw new MomoException($exception->getMessage(), 0, null, $exception);
        }

        if ($response->getStatus() >= 400)
            throw new MomoException(
                "MTN MoMo API error (HTTP " . $response->getStatus() . ")",
                $response->getStatus(),
                $response->getBody()
            );

        return $response;
    }

    /**
     * En-têtes des appels authentifiés
     *
     * @return array
     */
    protected function authHeaders()
    {
        return [
            'Authorization' => 'Bearer ' . $this->getAccessTokenValue(),
            'X-Target-Environment' => $this->environment,
            'Ocp-Apim-Subscription-Key' => $this->subscriptionKey,
        ];
    }

    /**
     * Get token
     *
     * @return Token
     * @throws MomoException
     */
    public function getToken()
    {
        if (!$this->apiKey)
            throw new \InvalidArgumentException("apiKey should be specified");

        $response = $this->send(\HTTP_Request2::METHOD_POST, $this->getProductBaseUrl() . self::TOKEN_URI, [
            'Authorization' => 'Basic ' . base64_encode($this->xReferenceId . ':' . $this->apiKey),
            'Ocp-Apim-Subscription-Key' => $this->subscriptionKey,
        ]);

        return Token::create(json_decode($response->getBody(), true));
    }

    /**
     * Get account balance
     *
     * @return Balance
     * @throws MomoException
     */
    public function getAccountBalance()
    {
        $response = $this->send(
            \HTTP_Request2::METHOD_GET,
            $this->getProductBaseUrl() . self::BALANCE_URI,
            $this->authHeaders()
        );

        return Balance::create(json_decode($response->getBody(), true));
    }

    /**
     * Vérifie qu'un titulaire de compte est actif
     *
     * @param string $accountHolderId
     * @return bool
     * @throws MomoException
     */
    public function isAccountHolderActive($accountHolderId)
    {
        $id = $this->accountHolderIdType === 'msisdn' ? $this->formatPartyId($accountHolderId) : $accountHolderId;
        $url = $this->getProductBaseUrl() . self::ACCOUNT_HOLDER_URI . "/" . $this->accountHolderIdType . "/" . rawurlencode($id) . "/active";

        $response = $this->send(\HTTP_Request2::METHOD_GET, $url, $this->authHeaders());
        $data = json_decode($response->getBody(), true);

        return is_array($data) ? !empty($data['result']) : $response->getStatus() === 200;
    }

    /**
     * Ancien nom, gardé pour compatibilité
     *
     * @param string $accountHolderId
     * @return array
     * @throws MomoException
     */
    public function getAccountHolderInfo($accountHolderId)
    {
        return ['result' => $this->isAccountHolderActive($accountHolderId)];
    }

    /**
     * Start a payment transaction
     *
     * @param string $externalId
     * @param string $partyId
     * @param string|int|float $amount
     * @param string $currency
     * @param string $payerMessage
     * @param string $payeeNote
     * @param string $partyKey 'payer' (collection) ou 'payee' (disbursement)
     * @return array ['referenceId' => string, 'statusCode' => int]
     * @throws MomoException
     */
    protected function transact($externalId, $partyId, $amount, $currency, $payerMessage = '', $payeeNote = '', $partyKey = 'payer')
    {
        $referenceId = $this->getUuid();

        $headers = $this->authHeaders() + [
            'X-Reference-Id' => $referenceId,
            'Content-Type' => 'application/json;charset=utf-8',
        ];

        if ($this->callbackUrl && strpos($this->callbackUrl, 'localhost') === false)
            $headers['X-Callback-Url'] = $this->callbackUrl;

        $response = $this->send(\HTTP_Request2::METHOD_POST, $this->transactionUrl(), $headers, [
            'amount' => (string) $amount,
            'currency' => $currency,
            'externalId' => (string) $externalId,
            $partyKey => [
                'partyIdType' => 'MSISDN',
                'partyId' => $this->formatPartyId($partyId),
            ],
            'payerMessage' => $payerMessage,
            'payeeNote' => $payeeNote,
        ]);

        return ['referenceId' => $referenceId, 'statusCode' => $response->getStatus()];
    }

    /**
     * Get transaction status
     *
     * @param string $referenceId
     * @return TransactionStatus
     * @throws MomoException
     */
    public function getTransactionStatus($referenceId)
    {
        $response = $this->send(
            \HTTP_Request2::METHOD_GET,
            $this->transactionUrl() . "/" . rawurlencode($referenceId),
            $this->authHeaders()
        );

        return TransactionStatus::create(json_decode($response->getBody(), true));
    }
}
