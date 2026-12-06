<?php

namespace Kouyatekarim\Momoapi\Responses;

class Balance extends Response
{
    /**
     * @var string $availableBalance
     */
    protected $availableBalance;

    /**
     * @var string $currency
     */
    protected $currency;

    /**
     * @return string
     */
    public function getAvailableBalance()
    {
        return $this->availableBalance;
    }

    /**
     * @return string
     */
    public function getCurrency()
    {
        return $this->currency;
    }
}
