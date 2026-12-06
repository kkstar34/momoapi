<?php
/**
 * User: Kouyate Karim
 * Date: 15/12/2020
 */

namespace Kouyatekarim\Momoapi\Products;

use Kouyatekarim\Momoapi\Responses\TransactionStatus;

/**
 * Class Collection
 */
class Collection extends Product
{
    const REQUEST_TO_PAY_URI = "/v1_0/requesttopay";

    protected function getProductBaseUrl()
    {
        return $this->getBaseUrl() . "/collection";
    }

    protected function transactionUrl()
    {
        return $this->getProductBaseUrl() . self::REQUEST_TO_PAY_URI;
    }

    /**
     * Start request to pay transaction
     *
     * @param string $externalId
     * @param string $partyId numéro du payeur (avec ou sans indicatif)
     * @param string|int|float $amount
     * @param string $currency
     * @param string $payerMessage
     * @param string $payeeNote
     * @return array ['referenceId' => string, 'statusCode' => int] : gardez referenceId pour suivre le paiement
     * @throws \Kouyatekarim\Momoapi\Exceptions\MomoException
     */
    public function requestToPay($externalId, $partyId, $amount, $currency, $payerMessage = '', $payeeNote = '')
    {
        return $this->transact($externalId, $partyId, $amount, $currency, $payerMessage, $payeeNote, 'payer');
    }

    /**
     * Get request to pay transaction status
     *
     * @param string $referenceId referenceId renvoyé par requestToPay()
     * @return TransactionStatus
     * @throws \Kouyatekarim\Momoapi\Exceptions\MomoException
     */
    public function getRequestToPayStatus($referenceId)
    {
        return $this->getTransactionStatus($referenceId);
    }
}
