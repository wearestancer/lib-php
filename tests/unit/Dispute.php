<?php

namespace Stancer\tests\unit;

use Stancer;
use Stancer\Enum\ApiVersion;

class Dispute extends Stancer\Tests\atoum
{
    use Stancer\Tests\Provider\Currencies;

    /**
     * @tags Dispute
     */
    public function testClass()
    {
        $this
            ->currentlyTestedClass()
                ->isSubclassOf(Stancer\Core\AbstractObject::class)
                ->hasTrait(Stancer\Traits\SearchTrait::class)
        ;
    }

    /**
     * @tags AbstractObject Dispute
     */
    public function testGetAmount()
    {
        $this
            ->if($amount = $this->getRandomAmount())
            ->then
                ->assert('camelCase method')
                    ->variable($this->newTestedInstance->getAmount())
                        ->isNull

                    ->exception(function () use ($amount) {
                        $this->testedInstance->setAmount($amount);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "amount".')

                    ->if($this->testedInstance->hydrate(['amount' => $amount]))
                    ->then
                        ->integer($this->testedInstance->getAmount())
                            ->isIdenticalTo($amount)

                ->assert('snake_case method')
                    ->variable($this->newTestedInstance->get_amount())
                        ->isNull

                    ->exception(function () use ($amount) {
                        $this->testedInstance->set_amount($amount);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "amount".')

                    ->if($this->testedInstance->hydrate(['amount' => $amount]))
                    ->then
                        ->integer($this->testedInstance->get_amount())
                            ->isIdenticalTo($amount)

                ->assert('property')
                    ->variable($this->newTestedInstance->amount)
                        ->isNull

                    ->exception(function () use ($amount) {
                        $this->testedInstance->amount = $amount;
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "amount".')

                    ->if($this->testedInstance->hydrate(['amount' => $amount]))
                    ->then
                        ->integer($this->testedInstance->amount)
                            ->isIdenticalTo($amount)
        ;
    }

    /**
     * @tags AbstractObject Dispute
     *
     * @dataProvider cardCurrencyDataProvider
     *
     * @param mixed $currency
     */
    public function testGetCurrency($currency)
    {
        $this
            ->assert('camelCase method')
                ->variable($this->newTestedInstance->getCurrency())
                    ->isNull

                ->exception(function () use ($currency) {
                    $this->testedInstance->setCurrency($currency);
                })
                    ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                    ->message
                        ->isIdenticalTo('You are not allowed to modify "currency".')

                ->if($this->testedInstance->hydrate(['currency' => $currency]))
                ->then
                    ->string($this->testedInstance->getCurrency())
                        ->isIdenticalTo(strtolower($currency))

            ->assert('snake_case method')
                ->variable($this->newTestedInstance->get_currency())
                    ->isNull

                ->exception(function () use ($currency) {
                    $this->testedInstance->set_currency($currency);
                })
                    ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                    ->message
                        ->isIdenticalTo('You are not allowed to modify "currency".')

                ->if($this->testedInstance->hydrate(['currency' => $currency]))
                ->then
                    ->string($this->testedInstance->get_currency())
                        ->isIdenticalTo(strtolower($currency))

            ->assert('property')
                ->variable($this->newTestedInstance->currency)
                    ->isNull

                ->exception(function () use ($currency) {
                    $this->testedInstance->currency = $currency;
                })
                    ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                    ->message
                        ->isIdenticalTo('You are not allowed to modify "currency".')

                ->if($this->testedInstance->hydrate(['currency' => $currency]))
                ->then
                    ->string($this->testedInstance->currency)
                        ->isIdenticalTo(strtolower($currency))
        ;
    }

    /**
     * @tags AbstractObject Dispute
     */
    public function testGetEndpoint()
    {
        $this
            ->given($this->newTestedInstance)
            ->then
                ->string($this->testedInstance->getEndpoint())
                    ->isIdenticalTo('disputes')
        ;
    }

    /**
     * @tags AbstractObject Dispute
     */
    public function testGetFee()
    {
        $this
            ->if($fee = $this->getRandomAmount())
            ->then
                ->assert('camelCase method')
                    ->variable($this->newTestedInstance->getFee())
                        ->isNull

                    ->exception(function () use ($fee) {
                        $this->testedInstance->setFee($fee);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "fee".')

                    ->if($this->testedInstance->hydrate(['fee' => $fee]))
                    ->then
                        ->integer($this->testedInstance->getFee())
                            ->isIdenticalTo($fee)

                ->assert('snake_case method')
                    ->variable($this->newTestedInstance->get_fee())
                        ->isNull

                    ->exception(function () use ($fee) {
                        $this->testedInstance->set_fee($fee);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "fee".')

                    ->if($this->testedInstance->hydrate(['fee' => $fee]))
                    ->then
                        ->integer($this->testedInstance->get_fee())
                            ->isIdenticalTo($fee)

                ->assert('property')
                    ->variable($this->newTestedInstance->fee)
                        ->isNull

                    ->exception(function () use ($fee) {
                        $this->testedInstance->fee = $fee;
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "fee".')

                    ->if($this->testedInstance->hydrate(['fee' => $fee]))
                    ->then
                        ->integer($this->testedInstance->fee)
                            ->isIdenticalTo($fee)
        ;
    }

    /**
     * @tags AbstractObject AliasTrait Dispute
     */
    public function testGetOrderId()
    {
        $this
            ->if($orderId = uniqid())
            ->then
                ->assert('camelCase method')
                    ->variable($this->newTestedInstance->getOrderId())
                        ->isNull

                    ->exception(function () use ($orderId) {
                        $this->testedInstance->setOrderId($orderId);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "orderId".')

                    ->if($this->testedInstance->hydrate(['orderId' => $orderId]))
                    ->then
                        ->string($this->testedInstance->getOrderId())
                            ->isIdenticalTo($orderId)

                ->assert('snake_case method')
                    ->variable($this->newTestedInstance->get_order_id())
                        ->isNull

                    ->exception(function () use ($orderId) {
                        $this->testedInstance->set_order_id($orderId);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "orderId".')

                    ->if($this->testedInstance->hydrate(['orderId' => $orderId]))
                    ->then
                        ->string($this->testedInstance->get_order_id())
                            ->isIdenticalTo($orderId)

                ->assert('camelCase property')
                    ->variable($this->newTestedInstance->orderId)
                        ->isNull

                    ->exception(function () use ($orderId) {
                        $this->testedInstance->orderId = $orderId;
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "orderId".')

                    ->if($this->testedInstance->hydrate(['orderId' => $orderId]))
                    ->then
                        ->string($this->testedInstance->orderId)
                            ->isIdenticalTo($orderId)

                ->assert('snake_case property')
                    ->variable($this->newTestedInstance->order_id)
                        ->isNull

                    ->exception(function () use ($orderId) {
                        $this->testedInstance->order_id = $orderId;
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "orderId".')

                    ->if($this->testedInstance->hydrate(['orderId' => $orderId]))
                    ->then
                        ->string($this->testedInstance->order_id)
                            ->isIdenticalTo($orderId)
        ;
    }

    /**
     * @tags AbstractObject AliasTrait Dispute
     */
    public function testGetPayment()
    {
        $this
            ->if($payment = new Stancer\Payment())
            ->then
                ->assert('camelCase method')
                    ->variable($this->newTestedInstance->getPayment())
                        ->isNull

                    ->exception(function () use ($payment) {
                        $this->testedInstance->setPayment($payment);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "payment".')

                    ->if($this->testedInstance->hydrate(['payment' => $payment]))
                    ->then
                        ->object($this->testedInstance->getPayment())
                            ->isIdenticalTo($payment)

                ->assert('snake_case method')
                    ->variable($this->newTestedInstance->get_payment())
                        ->isNull

                    ->exception(function () use ($payment) {
                        $this->testedInstance->set_payment($payment);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "payment".')

                    ->if($this->testedInstance->hydrate(['payment' => $payment]))
                    ->then
                        ->object($this->testedInstance->get_payment())
                            ->isIdenticalTo($payment)

                ->assert('property')
                    ->variable($this->newTestedInstance->payment)
                        ->isNull

                    ->exception(function () use ($payment) {
                        $this->testedInstance->payment = $payment;
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "payment".')

                    ->if($this->testedInstance->hydrate(['payment' => $payment]))
                    ->then
                        ->object($this->testedInstance->payment)
                            ->isIdenticalTo($payment)
        ;
    }

    /**
     * @tags AbstractObject AliasTrait Dispute
     */
    public function testGetPaymentIntent()
    {
        $this
            ->if(Stancer\Config::getGlobal()->setVersion(ApiVersion::VERSION_2))
            ->if($payment_intent = new Stancer\PaymentIntent())
            ->then
                ->assert('camelCase method')
                    ->variable($this->newTestedInstance->getPaymentIntent())
                        ->isNull

                    ->exception(function () use ($payment_intent) {
                        $this->testedInstance->setPaymentIntent($payment_intent);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "paymentIntent".')

                    ->if($this->testedInstance->hydrate(['payment_intent' => $payment_intent]))
                    ->then
                        ->object($this->testedInstance->getPaymentIntent())
                            ->isIdenticalTo($payment_intent)

                ->assert('snake_case method')
                    ->variable($this->newTestedInstance->get_payment_intent())
                        ->isNull

                    ->exception(function () use ($payment_intent) {
                        $this->testedInstance->set_payment_intent($payment_intent);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "paymentIntent".')

                    ->if($this->testedInstance->hydrate(['payment_intent' => $payment_intent]))
                    ->then
                        ->object($this->testedInstance->get_payment_intent())
                            ->isIdenticalTo($payment_intent)

                ->assert('camelCase property')
                    ->variable($this->newTestedInstance->paymentIntent)
                        ->isNull

                    ->exception(function () use ($payment_intent) {
                        $this->testedInstance->paymentIntent = $payment_intent;
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "paymentIntent".')

                    ->if($this->testedInstance->hydrate(['payment_intent' => $payment_intent]))
                    ->then
                        ->object($this->testedInstance->paymentIntent)
                            ->isIdenticalTo($payment_intent)

                ->assert('snake_case property')
                    ->variable($this->newTestedInstance->payment_intent)
                        ->isNull

                    ->exception(function () use ($payment_intent) {
                        $this->testedInstance->payment_intent = $payment_intent;
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "paymentIntent".')

                    ->if($this->testedInstance->hydrate(['payment_intent' => $payment_intent]))
                    ->then
                        ->object($this->testedInstance->payment_intent)
                            ->isIdenticalTo($payment_intent)
        ;
    }

    /**
     * @tags AbstractObject AliasTrait Dispute
     */
    public function testGetPayout()
    {
        $this
            ->if($payout = new Stancer\Payout())
            ->then
                ->assert('camelCase method')
                    ->variable($this->newTestedInstance->getPayout())
                        ->isNull

                    ->exception(function () use ($payout) {
                        $this->testedInstance->setPayout($payout);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "payout".')

                    ->if($this->testedInstance->hydrate(['payout' => $payout]))
                    ->then
                        ->object($this->testedInstance->getPayout())
                            ->isIdenticalTo($payout)

                ->assert('snake_case method')
                    ->variable($this->newTestedInstance->get_payout())
                        ->isNull

                    ->exception(function () use ($payout) {
                        $this->testedInstance->set_payout($payout);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "payout".')

                    ->if($this->testedInstance->hydrate(['payout' => $payout]))
                    ->then
                        ->object($this->testedInstance->get_payout())
                            ->isIdenticalTo($payout)

                ->assert('property')
                    ->variable($this->newTestedInstance->payout)
                        ->isNull

                    ->exception(function () use ($payout) {
                        $this->testedInstance->payout = $payout;
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "payout".')

                    ->if($this->testedInstance->hydrate(['payout' => $payout]))
                    ->then
                        ->object($this->testedInstance->payout)
                            ->isIdenticalTo($payout)
        ;
    }

    /**
     * @tags AbstractObject AliasTrait Dispute
     */
    public function testGetResponse()
    {
        $this
            ->if($response = uniqid())
            ->then
                ->assert('camelCase method')
                    ->variable($this->newTestedInstance->getResponse())
                        ->isNull

                    ->exception(function () use ($response) {
                        $this->testedInstance->setResponse($response);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "response".')

                    ->if($this->testedInstance->hydrate(['response' => $response]))
                    ->then
                        ->string($this->testedInstance->getResponse())
                            ->isIdenticalTo($response)

                ->assert('snake_case method')
                    ->variable($this->newTestedInstance->get_response())
                        ->isNull

                    ->exception(function () use ($response) {
                        $this->testedInstance->set_response($response);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "response".')

                    ->if($this->testedInstance->hydrate(['response' => $response]))
                    ->then
                        ->string($this->testedInstance->get_response())
                            ->isIdenticalTo($response)

                ->assert('property')
                    ->variable($this->newTestedInstance->response)
                        ->isNull

                    ->exception(function () use ($response) {
                        $this->testedInstance->response = $response;
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "response".')

                    ->if($this->testedInstance->hydrate(['response' => $response]))
                    ->then
                        ->string($this->testedInstance->response)
                            ->isIdenticalTo($response)
        ;
    }

    /**
     * @tags AbstractObject Dispute DisputeStatus
     */
    public function testGetStatus()
    {
        $this
            ->if($status = $this->choose(Stancer\Dispute\Status::cases()))
            ->then
                ->assert('camelCase method')
                    ->variable($this->newTestedInstance->getStatus())
                        ->isNull

                    ->exception(function () use ($status) {
                        $this->testedInstance->setStatus($status);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "status".')

                    ->if($this->testedInstance->hydrate(['status' => $status]))
                    ->then
                        ->enum($this->testedInstance->getStatus())
                            ->isIdenticalTo($status)

                ->assert('snake_case method')
                    ->variable($this->newTestedInstance->get_status())
                        ->isNull

                    ->exception(function () use ($status) {
                        $this->testedInstance->set_status($status);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "status".')

                    ->if($this->testedInstance->hydrate(['status' => $status]))
                    ->then
                        ->enum($this->testedInstance->get_status())
                            ->isIdenticalTo($status)

                ->assert('property')
                    ->variable($this->newTestedInstance->status)
                        ->isNull

                    ->exception(function () use ($status) {
                        $this->testedInstance->status = $status;
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "status".')

                    ->if($this->testedInstance->hydrate(['status' => $status]))
                    ->then
                        ->enum($this->testedInstance->status)
                            ->isIdenticalTo($status)
        ;
    }

    /**
     * @tags AbstractObject Dispute
     */
    public function testGetType()
    {
        $this
            ->if($type = uniqid())
            ->then
                ->assert('camelCase method')
                    ->variable($this->newTestedInstance->getType())
                        ->isNull

                    ->exception(function () use ($type) {
                        $this->testedInstance->setType($type);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "type".')

                    ->if($this->testedInstance->hydrate(['type' => $type]))
                    ->then
                        ->string($this->testedInstance->getType())
                            ->isIdenticalTo($type)

                ->assert('snake_case method')
                    ->variable($this->newTestedInstance->get_type())
                        ->isNull

                    ->exception(function () use ($type) {
                        $this->testedInstance->set_type($type);
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "type".')

                    ->if($this->testedInstance->hydrate(['type' => $type]))
                    ->then
                        ->string($this->testedInstance->get_type())
                            ->isIdenticalTo($type)

                ->assert('property')
                    ->variable($this->newTestedInstance->type)
                        ->isNull

                    ->exception(function () use ($type) {
                        $this->testedInstance->type = $type;
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "type".')

                    ->if($this->testedInstance->hydrate(['type' => $type]))
                    ->then
                        ->string($this->testedInstance->type)
                            ->isIdenticalTo($type)
        ;
    }
}
