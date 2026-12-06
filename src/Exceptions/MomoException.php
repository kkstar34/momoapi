<?php

namespace Kouyatekarim\Momoapi\Exceptions;

/**
 * Erreur renvoyée par l'API MTN MoMo (ou erreur réseau)
 */
class MomoException extends \Exception
{
    /**
     * @var string|null $responseBody corps de la réponse de l'API, utile pour le diagnostic
     */
    protected $responseBody;

    public function __construct($message = "", $code = 0, $responseBody = null, $previous = null)
    {
        parent::__construct($message, (int) $code, $previous);
        $this->responseBody = $responseBody;
    }

    /**
     * @return string|null
     */
    public function getResponseBody()
    {
        return $this->responseBody;
    }
}
