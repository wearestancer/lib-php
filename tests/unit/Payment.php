<?php

namespace Stancer\tests\unit;

use mock;
use Stancer;
use Stancer\Payment as testedClass;

class Payment extends Stancer\Tests\atoum
{
    use Stancer\Tests\Provider\Currencies;
    use Stancer\Tests\Provider\Network;

    //region mixed tests

    public function responseMessageDataProvider()
    {
        $datas = [
            '00' => ['00', 'OK'],
            '05' => ['05', 'Do not honor'],
            '41' => ['41', 'Lost card'],
            '42' => ['42', 'Stolen card'],
            '51' => ['51', 'Insufficient funds'],
        ];

        do {
            $key = substr(uniqid(), -2);
        } while (array_key_exists($key, $datas));

        $datas[$key] = [$key, 'Unknown'];

        return $datas;
    }

    public function versionAuthReturnUrlProvider(): array
    {
        return [
            [
                Stancer\Enum\ApiVersion::VERSION_1,
                fn ($url) => [
                    'return_url' => $url,
                    'status' => Stancer\Auth\Status::REQUEST,
                ],
            ],
            [
                Stancer\Enum\ApiVersion::VERSION_2,
                fn ($_) => true,
            ],
        ];
    }

    public function versionAuthStatusProvider(): array
    {
        return [
            [
                Stancer\Enum\ApiVersion::VERSION_1,
                [
                    'status' => Stancer\Auth\Status::REQUEST,
                ],
            ],
            [
                Stancer\Enum\ApiVersion::VERSION_2,
                true,
            ],
        ];
    }

    /**
     * @tags AbstractObject Address Payment
     */
    public function testBillingAddress()
    {
        $this
            ->given($this->newTestedInstance)
            ->then
            ->assert('Full new address')
                ->if($address = new Stancer\Address())
                ->and($address->setCity($this->getRandomString(1, 50)))
                ->and($address->setCountry($this->getRandomString(2)))
                ->and($address->setLine1($this->getRandomString(1, 50)))
                ->and($address->setLine2($this->getRandomString(1, 50)))
                ->and($address->setLine3($this->getRandomString(1, 50)))
                ->and($address->setMetadata([$this->getRandomString(1, 50)]))
                ->and($address->setState($this->getRandomString(1, 3)))
                ->and($address->setzipCode($this->getRandomString(1, 16)))

                ->variable($this->newTestedInstance->getBillingAddress())
                    ->isNull

                ->object($this->testedInstance->setBillingAddress($address))
                    ->isTestedInstance

                ->object($this->testedInstance->getBillingAddress())
                    ->isIdenticalTo($address)

            ->given($this->newTestedInstance)
            ->assert('ID address')
                ->if($address = new Stancer\Address('addr_' . $this->getRandomString(24)))

                ->variable($this->testedInstance->getBillingAddress())
                    ->isNull

                ->object($this->testedInstance->setBillingAddress($address))
                    ->isTestedInstance

                ->object($this->testedInstance->getBillingAddress())
                    ->isIdenticalTo($address)
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Payment TransactionTrait
     *
     * @DataProvider versionDataProvider
     */
    public function testCharge(Stancer\Enum\ApiVersion $version)
    {
        $this
            ->if($client = new mock\GuzzleHttp\Client())
            ->and($response = new mock\GuzzleHttp\Psr7\Response())
            ->and($this->calling($client)->request = $response)

            ->and($this->mockConfig($client, $version))

            ->assert('Test with a card token')
                ->given($options = [
                    'amount' => $this->getRandomAmount(),
                    'currency' => 'eur',
                    'description' => 'Stripe compatible charge',
                    'source' => 'card_' . uniqid(),
                ])
                ->and($json = [
                    'amount' => $options['amount'],
                    'currency' => $options['currency'],
                    'description' => $options['description'],
                    'card' => $options['source'],
                ])

                ->if($this->calling($response)->getBody = new Stancer\Http\Stream(json_encode($json)))
                ->and($obj = $this->newTestedInstance)
                ->then
                    ->when(function () use ($options, &$obj) {
                        $obj = testedClass::charge($options);
                    })
                        ->error()
                            ->withType(E_USER_DEPRECATED)
                            ->exists()

                    ->object($obj)
                        ->isInstanceOf(testedClass::class)

                    ->integer($obj->getAmount())
                        ->isIdenticalTo($options['amount'])

                    ->object($card = $obj->getCard())
                        ->isInstanceOf(Stancer\Card::class)

                    ->string($card->getId())
                        ->isIdenticalTo($options['source'])

            ->assert('Test with a sepa object')
                ->given($options = [
                    'amount' => $this->getRandomAmount(),
                    'currency' => 'eur',
                    'description' => 'Stripe compatible charge',
                    'source' => [
                        'object' => 'bank_account',
                        'account_number' => 'DE91 1000 0000 0123 4567 89',
                        'account_holder_name' => uniqid(),
                    ],
                ])
                ->and($json = [
                    'amount' => $options['amount'],
                    'currency' => $options['currency'],
                    'description' => $options['description'],
                    'sepa' => [
                        'id' => 'sepa_' . uniqid(),
                        'last4' => '6789',
                        'name' => $options['source']['account_holder_name'],
                    ],
                ])

                ->if($this->calling($response)->getBody = new Stancer\Http\Stream(json_encode($json)))
                ->and($obj = $this->newTestedInstance)
                ->then
                    ->when(function () use ($options, &$obj) {
                        $obj = testedClass::charge($options);
                    })
                        ->error()
                            ->withType(E_USER_DEPRECATED)
                            ->exists()

                    ->object($obj)
                        ->isInstanceOf(testedClass::class)

                    ->integer($obj->getAmount())
                        ->isIdenticalTo($options['amount'])

                    ->object($sepa = $obj->getSepa())
                        ->isInstanceOf(Stancer\Sepa::class)

                    ->string($sepa->getFormattedIban())
                        ->isIdenticalTo($options['source']['account_number'])

                    ->string($sepa->getName())
                        ->isIdenticalTo($options['source']['account_holder_name'])

            ->assert('Test with a sepa token (in object)')
                ->given($id = 'sepa_' . uniqid())
                ->and($last = substr(uniqid(), 0, 4))
                ->and($options = [
                    'amount' => $this->getRandomAmount(),
                    'currency' => 'eur',
                    'description' => 'Stripe compatible charge',
                    'source' => [
                        'id' => $id,
                    ],
                ])
                ->and($json = [
                    'amount' => $options['amount'],
                    'currency' => $options['currency'],
                    'description' => $options['description'],
                    'sepa' => [
                        'id' => $id,
                        'last4' => $last,
                    ],
                ])

                ->if($this->calling($response)->getBody = new Stancer\Http\Stream(json_encode($json)))
                ->and($obj = $this->newTestedInstance)
                ->then
                    ->when(function () use ($options, &$obj) {
                        $obj = testedClass::charge($options);
                    })
                        ->error()
                            ->withType(E_USER_DEPRECATED)
                            ->exists()

                    ->object($obj)
                        ->isInstanceOf(testedClass::class)

                    ->integer($obj->getAmount())
                        ->isIdenticalTo($options['amount'])

                    ->object($sepa = $obj->getSepa())
                        ->isInstanceOf(Stancer\Sepa::class)

                    ->string($sepa->getId())
                        ->isIdenticalTo($id)

                    ->string($sepa->getLast4())
                        ->isIdenticalTo($last)
        ;
    }

    /**
     * @tags Payment
     */
    public function testClass()
    {
        $this
            ->currentlyTestedClass()
                ->isSubclassOf(Stancer\Core\AbstractObject::class)
                ->hasTrait(Stancer\Traits\AmountTrait::class)
                ->hasTrait(Stancer\Traits\SearchTrait::class)
        ;
    }

    /**
     *  @tags AbstractObject Payment
     */
    public function testDelete()
    {
        $this
            ->exception(function () {
                $this->newTestedInstance(uniqid())->delete();
            })
                ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                ->message
                    ->isIdenticalTo('You are not allowed to delete a payment, you need to refund it instead.')
        ;
    }

    /**
     *  @tags AbstractObject Payment
     */
    public function testFilterListParams()
    {
        $gen = function ($length) {
            $text = '';

            for ($i = 0; $i < $length; $i++) {
                $text .= chr(rand(65, 122));
            }

            return $text;
        };

        $this
            ->given($this->newTestedInstance)
            ->and($order = ['order_id' => uniqid()])
            ->and($unique = ['unique_id' => uniqid()])
            ->then
                ->assert('Remove unknown')
                    ->array($this->testedInstance->filterListParams([uniqid() => uniqid()]))
                        ->isEmpty

                ->assert('Allow order_id')
                    ->array($this->testedInstance->filterListParams($order))
                        ->isIdenticalTo($order)

                ->assert('Validate order_id')
                    ->exception(function () {
                        $this->testedInstance->filterListParams(['order_id' => rand(1, PHP_INT_MAX)]);
                    })
                        ->isInstanceOf(Stancer\Exceptions\InvalidSearchOrderIdFilterException::class)
                        ->message
                            ->isIdenticalTo('Order ID must be a string.')

                    ->exception(function () use ($gen) {
                        $this->testedInstance->filterListParams(['order_id' => $gen(37)]);
                    })
                        ->isInstanceOf(Stancer\Exceptions\InvalidSearchOrderIdFilterException::class)
                        ->message
                            ->isIdenticalTo('A valid order ID must be between 1 and 36 characters.')

                ->assert('Allow unique_id')
                    ->array($this->testedInstance->filterListParams($unique))
                        ->isIdenticalTo($unique)

                ->assert('Validate unique_id')
                    ->exception(function () {
                        $this->testedInstance->filterListParams(['unique_id' => rand(1, PHP_INT_MAX)]);
                    })
                        ->isInstanceOf(Stancer\Exceptions\InvalidSearchUniqueIdFilterException::class)
                        ->message
                            ->isIdenticalTo('Unique ID must be a string.')

                    ->exception(function () use ($gen) {
                        $this->testedInstance->filterListParams(['unique_id' => $gen(37)]);
                    })
                        ->isInstanceOf(Stancer\Exceptions\InvalidSearchUniqueIdFilterException::class)
                        ->message
                            ->isIdenticalTo('A valid unique ID must be between 1 and 36 characters.')
        ;
    }

    /**
     *  @tags AbstractObject AliasTrait Payment
     */
    public function testGetDateBank()
    {
        $this
            ->if($this->newTestedInstance)
            ->and($date = new \DateTime())
            ->then
                ->variable($this->testedInstance->getDateBank())
                    ->isNull

                ->variable($this->testedInstance->get_date_bank())
                    ->isNull

                ->variable($this->testedInstance->dateBank)
                    ->isNull

                ->variable($this->testedInstance->date_bank)
                    ->isNull

                ->exception(function () use ($date) {
                    $this->testedInstance->setDateBank($date);
                })
                    ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                    ->message
                        ->isIdenticalTo('You are not allowed to modify "dateBank".')

                ->exception(function () use ($date) {
                    $this->testedInstance->set_date_bank($date);
                })
                    ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                    ->message
                        ->isIdenticalTo('You are not allowed to modify "dateBank".')

                ->exception(function () use ($date) {
                    $this->testedInstance->dateBank = $date;
                })
                    ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                    ->message
                        ->isIdenticalTo('You are not allowed to modify "dateBank".')

                ->exception(function () use ($date) {
                    $this->testedInstance->date_bank = $date;
                })
                    ->isInstanceOf(Stancer\Exceptions\BadPropertyAccessException::class)
                    ->message
                        ->isIdenticalTo('You are not allowed to modify "dateBank".')

            ->if($this->testedInstance->hydrate(['dateBank' => $date]))
            ->then
                ->dateTime($this->testedInstance->getDateBank())
                    ->isEqualTo($date)

                ->dateTime($this->testedInstance->get_date_bank())
                    ->isEqualTo($date)

                ->dateTime($this->testedInstance->dateBank)
                    ->isEqualTo($date)

                ->dateTime($this->testedInstance->date_bank)
                    ->isEqualTo($date)
        ;
    }

    /**
     * @tags AbstractObject AliasTrait Payment
     *
     * @dataProvider versionDataProvider
     */
    public function testGetEndpoint(Stancer\Enum\ApiVersion $version)
    {
        $this
            ->given($endpoint = [1 => 'checkout', 2 => 'payments'])
            ->assert('Default as v1')
            ->given(Stancer\Config::init([])->setVersion($version))
                ->given($this->newTestedInstance)
                ->then
                    ->string($this->testedInstance->getEndpoint())
                        ->isIdenticalTo($endpoint[$version->value])

                    ->string($this->testedInstance->endpoint)
                        ->isIdenticalTo($endpoint[$version->value])
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Payment TransactionTrait
     *
     * @dataProvider versionDataProvider
     */
    public function testGetPaymentPageUrl(Stancer\Enum\ApiVersion $version)
    {
        $this
            ->given($secret = 'stest_' . $this->getRandomString(24))
            ->and($public = 'ptest_' . $this->getRandomString(24))
            ->and($config = Stancer\Config::init([$secret]))
            ->and($config->setDebug(false))
            ->and($config->setVersion($version))

            ->if($client = new mock\Stancer\Http\Client())
            ->and($response = $this->mockJsonResponse('payment', 'create-no-method'))
            ->and($this->calling($client)->request = $response)

            ->and($config->setHttpClient($client))

            ->if($amount = $this->getRandomAmount())
            ->and($currency = $this->cardCurrencyDataProvider(true))

            ->if($return = 'https://www.example.org?' . uniqid())
            ->and($url = vsprintf('https://%s/%s/', [
                str_replace('api', 'payment', $config->getHost()),
                $public,
            ]))

            ->if($lang = uniqid())
            ->and($params = [
                'lang' => $lang,
                uniqid() => uniqid(),
            ])

            ->and($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($amount))
            ->and($this->testedInstance->setCurrency($currency))
            ->then
                ->assert('should raise if no API key / camelCase method')
                    ->exception(function () {
                        $this->testedInstance->getPaymentPageUrl();
                    })
                        ->isInstanceOf(Stancer\Exceptions\MissingApiKeyException::class)
                        ->message
                            ->isIdenticalTo('You did not provide valid public API key for development.')

                ->assert('should raise if no API key / snake_case method')
                    ->exception(function () {
                        $this->testedInstance->get_payment_page_url();
                    })
                        ->isInstanceOf(Stancer\Exceptions\MissingApiKeyException::class)
                        ->message
                            ->isIdenticalTo('You did not provide valid public API key for development.')

                ->assert('should raise if no API key / camelCase property')
                    ->exception(function () {
                        $this->testedInstance->paymentPageUrl;
                    })
                        ->isInstanceOf(Stancer\Exceptions\MissingApiKeyException::class)
                        ->message
                            ->isIdenticalTo('You did not provide valid public API key for development.')

                ->assert('should raise if no API key / snake_case property')
                    ->exception(function () {
                        $this->testedInstance->payment_page_url;
                    })
                        ->isInstanceOf(Stancer\Exceptions\MissingApiKeyException::class)
                        ->message
                            ->isIdenticalTo('You did not provide valid public API key for development.')

            ->if($config->setKeys([$public, $secret]))
            ->then
                ->assert('should raise if no return URL / camelCase method')
                    ->exception(function () {
                        $this->testedInstance->getPaymentPageUrl();
                    })
                        ->isInstanceOf(Stancer\Exceptions\MissingReturnUrlException::class)
                        ->message
                            ->isIdenticalTo('You must provide a return URL before asking for the payment page.')

                ->assert('should raise if no return URL / snake_case method')
                    ->exception(function () {
                        $this->testedInstance->get_payment_page_url();
                    })
                        ->isInstanceOf(Stancer\Exceptions\MissingReturnUrlException::class)
                        ->message
                            ->isIdenticalTo('You must provide a return URL before asking for the payment page.')

                ->assert('should raise if no return URL / camelCase property')
                    ->exception(function () {
                        $this->testedInstance->paymentPageUrl;
                    })
                        ->isInstanceOf(Stancer\Exceptions\MissingReturnUrlException::class)
                        ->message
                            ->isIdenticalTo('You must provide a return URL before asking for the payment page.')

                ->assert('should raise if no return URL / snake_case property')
                    ->exception(function () {
                        $this->testedInstance->payment_page_url;
                    })
                        ->isInstanceOf(Stancer\Exceptions\MissingReturnUrlException::class)
                        ->message
                            ->isIdenticalTo('You must provide a return URL before asking for the payment page.')

            ->if($this->testedInstance->setReturnUrl($return))
            ->then
                ->assert('should raise if the payment is not sent / camelCase method')
                    ->exception(function () {
                        $this->testedInstance->getPaymentPageUrl();
                    })
                        ->isInstanceOf(Stancer\Exceptions\MissingPaymentIdException::class)
                        ->message
                            ->isIdenticalTo('A payment ID is mandatory to obtain a payment page URL. Maybe you forgot to send the payment.')

                ->assert('should raise if the payment is not sent / snake_case method')
                    ->exception(function () {
                        $this->testedInstance->get_payment_page_url();
                    })
                        ->isInstanceOf(Stancer\Exceptions\MissingPaymentIdException::class)
                        ->message
                            ->isIdenticalTo('A payment ID is mandatory to obtain a payment page URL. Maybe you forgot to send the payment.')

                ->assert('should raise if the payment is not sent / camelCase property')
                    ->exception(function () {
                        $this->testedInstance->paymentPageUrl;
                    })
                        ->isInstanceOf(Stancer\Exceptions\MissingPaymentIdException::class)
                        ->message
                            ->isIdenticalTo('A payment ID is mandatory to obtain a payment page URL. Maybe you forgot to send the payment.')

                ->assert('should raise if the payment is not sent / snake_case property')
                    ->exception(function () {
                        $this->testedInstance->payment_page_url;
                    })
                        ->isInstanceOf(Stancer\Exceptions\MissingPaymentIdException::class)
                        ->message
                            ->isIdenticalTo('A payment ID is mandatory to obtain a payment page URL. Maybe you forgot to send the payment.')

            ->if($this->testedInstance->send())
            ->then
                ->assert('should return the payment page URL / camelCase method')
                    ->string($this->testedInstance->getPaymentPageUrl())
                        ->isIdenticalTo($url . $this->testedInstance->getId())

                    ->string($this->testedInstance->getPaymentPageUrl($params))
                        ->isIdenticalTo($url . $this->testedInstance->getId() . '?lang=' . $lang)

                ->assert('should return the payment page URL / snake_case method')
                    ->string($this->testedInstance->get_payment_page_url())
                        ->isIdenticalTo($url . $this->testedInstance->get_id())

                    ->string($this->testedInstance->get_payment_page_url($params))
                        ->isIdenticalTo($url . $this->testedInstance->get_id() . '?lang=' . $lang)

                ->assert('should return the payment page URL / camelCase property')
                    ->string($this->testedInstance->paymentPageUrl)
                        ->isIdenticalTo($url . $this->testedInstance->id)

                ->assert('should return the payment page URL / snake_case property')
                    ->string($this->testedInstance->payment_page_url)
                        ->isIdenticalTo($url . $this->testedInstance->id)

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($amount))
            ->and($this->testedInstance->setCurrency($currency))
            ->if($this->testedInstance->send())
            ->then
                ->assert('should return the payment page URL without return url / camelCase method ')
                    ->string($this->testedInstance->getPaymentPageUrl([], true))
                        ->isIdenticalTo($url . $this->testedInstance->getId())

                    ->string($this->testedInstance->getPaymentPageUrl($params, true))
                        ->isIdenticalTo($url . $this->testedInstance->getId() . '?lang=' . $lang)

                ->assert('should return the payment page URL without return url / snake_case method')
                    ->string($this->testedInstance->get_payment_page_url([], true))
                        ->isIdenticalTo($url . $this->testedInstance->get_id())

                    ->string($this->testedInstance->get_payment_page_url($params, true))
                        ->isIdenticalTo($url . $this->testedInstance->get_id() . '?lang=' . $lang)
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Payment TransactionTrait Refunds
     *
     * @dataProvider versionDataProvider
     */
    public function testGetRefundableAmount(Stancer\Enum\ApiVersion $version)
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($this->mockConfig($client, $version))
            ->and($response = $this->mockJsonResponse('payment', 'read'))
        ;
        if ($version === Stancer\Enum\ApiVersion::VERSION_1) {
            $this->calling($client)->request = $response;
        } else {
            $this->calling($client)->request = $response;
            $refund = $this->mockJsonResponse('payment', 'refund_list');
            $this->calling($client)->request[1] = $refund;
        }

        $this
        ->if($data = $this->getFixtureData('payment', 'read'))
        ->and($paid = $data['amount'])
        ->and($id = $data['id'])

        ->if($completeRefund = new Stancer\Stub\Refund())
        ->and($completeRefund->testOnlySetAmount($paid))

        ->if($amount = $this->getRandomAmount($paid))
        ->and($partialRefund = new Stancer\Stub\Refund())
        ->and($partialRefund->testOnlySetAmount($amount))

        ->then
            ->assert('All paid amount is refundable if not refund was made')
                ->integer($this->newTestedInstance($id)->getRefundableAmount())
                    ->isIdenticalTo($paid)

                ->integer($this->testedInstance->getRefundedAmount())
                    ->isZero

            ->assert('When all was refunded, no more refund is possible')
                ->integer($this->newTestedInstance($id)->populate()->addRefunds($completeRefund)->getRefundableAmount())
                    ->isZero

                ->integer($this->testedInstance->getRefundedAmount())
                    ->isIdenticalTo($paid)

            ->assert('When one refund was done (' . $amount . ' / ' . $paid . ')')
                ->integer($this->newTestedInstance($id)->populate()->addRefunds($partialRefund)->getRefundableAmount())
                    ->isIdenticalTo($paid - $amount)

                ->integer($this->testedInstance->getRefundedAmount())
                    ->isIdenticalTo($amount)
        ;
    }

    /**
     * @tags AbstractObject Payment
     */
    public function testGetResponseAuthor()
    {
        $this
            ->given($author = $this->getRandomString(6))
            ->if($this->newTestedInstance)
            ->then
                ->variable($this->testedInstance->getResponseAuthor())
                    ->isNull

                ->exception(function () use ($author) {
                    $this->testedInstance->setResponseAuthor($author);
                })
                    ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                    ->message
                        ->isIdenticalTo('You are not allowed to modify "responseAuthor".')

            ->if($this->testedInstance->hydrate(['response_author' => $author]))
            ->then
                ->string($this->testedInstance->getResponseAuthor())
                    ->isIdenticalTo($author)
        ;
    }

    /**
     * @tags AbstractObject Payment
     */
    public function testGetReturnUrl_SetReturnUrl()
    {
        $this
            ->given($https = 'https://www.example.org/?' . uniqid())
            ->and($http = 'http://www.example.org/?' . uniqid())

            ->if($this->newTestedInstance)
            ->then
                ->variable($this->testedInstance->getReturnUrl())
                    ->isNull

                ->object($this->testedInstance->setReturnUrl($https))
                    ->isTestedInstance

                ->string($this->testedInstance->getReturnUrl())
                    ->isIdenticalTo($https)

                ->exception(function () use ($http) {
                    $this->testedInstance->setReturnUrl($http);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidUrlException::class)
                    ->message
                        ->isIdenticalTo('You must provide an HTTPS URL.')
        ;
    }

    /**
     * @tags AbstractObject AliasTrait Payment
     */
    public function testIsSuccess_IsNotSuccess()
    {
        $this
            ->assert('Default values')
                ->given($this->newTestedInstance)
                ->then
                    ->boolean($this->testedInstance->isSuccess())
                        ->isFalse('isSuccess')

                    ->boolean($this->testedInstance->isNotSuccess())
                        ->isTrue('isNotSuccess')

                    ->boolean($this->testedInstance->isError())
                        ->isFalse('isError')

                    ->boolean($this->testedInstance->isNotError())
                        ->isTrue('isNotError')
        ;

        $oks = [
            Stancer\Payment\Status::CAPTURE_SENT,
            Stancer\Payment\Status::CAPTURED,
            Stancer\Payment\Status::TO_CAPTURE,
        ];
        $noks = [
            Stancer\Payment\Status::CANCELED,
            Stancer\Payment\Status::DISPUTED,
            Stancer\Payment\Status::EXPIRED,
            Stancer\Payment\Status::FAILED,
        ];

        foreach ($oks as $status) {
            $this
                ->assert('Captured payment, "' . $status->value . '" is success')
                    ->given($this->newTestedInstance)
                    ->and($this->testedInstance->hydrate(['capture' => true, 'status' => $status]))
                    ->then
                        ->boolean($this->testedInstance->isSuccess())
                            ->isTrue('isSuccess')

                        ->boolean($this->testedInstance->isNotSuccess())
                            ->isFalse('isNotSuccess')

                        ->boolean($this->testedInstance->isError())
                            ->isFalse('isError')

                        ->boolean($this->testedInstance->isNotError())
                            ->isTrue('isNotError')
            ;
        }

        $this
            ->assert('Captured payment, "' . Stancer\Payment\Status::AUTHORIZED->value . '" is an error')
                ->given($this->newTestedInstance)
                ->and($this->testedInstance->hydrate(['capture' => true, 'status' => Stancer\Payment\Status::AUTHORIZED]))
                ->then
                    ->boolean($this->testedInstance->isSuccess())
                        ->isFalse('isSuccess')

                    ->boolean($this->testedInstance->isNotSuccess())
                        ->isTrue('isNotSuccess')

                    ->boolean($this->testedInstance->isError())
                        ->isTrue('isError')

                    ->boolean($this->testedInstance->isNotError())
                        ->isFalse('isNotError')
        ;

        foreach ($noks as $status) {
            $this
                ->assert('Captured payment, "' . $status->value . '" is an error')
                    ->given($this->newTestedInstance)
                    ->and($this->testedInstance->hydrate(['capture' => true, 'status' => $status]))
                    ->then
                        ->boolean($this->testedInstance->isSuccess())
                            ->isFalse('isSuccess')

                        ->boolean($this->testedInstance->isNotSuccess())
                            ->isTrue('isNotSuccess')

                        ->boolean($this->testedInstance->isError())
                            ->isTrue('isError')

                        ->boolean($this->testedInstance->isNotError())
                            ->isFalse('isNotError')
            ;
        }

        foreach ($oks as $status) {
            $this
                ->assert('Authorization only, "' . $status->value . '" is success')
                    ->given($this->newTestedInstance)
                    ->and($this->testedInstance->hydrate(['capture' => false, 'status' => $status]))
                    ->then
                        ->boolean($this->testedInstance->isSuccess())
                            ->isTrue('isSuccess')

                        ->boolean($this->testedInstance->isNotSuccess())
                            ->isFalse('isNotSuccess')

                        ->boolean($this->testedInstance->isError())
                            ->isFalse('isError')

                        ->boolean($this->testedInstance->isNotError())
                            ->isTrue('isNotError')
            ;
        }

        $this
            ->assert('Authorization only, "' . Stancer\Payment\Status::AUTHORIZED->value . '" is success')
                ->given($this->newTestedInstance)
                ->and($this->testedInstance->hydrate(['capture' => false, 'status' => Stancer\Payment\Status::AUTHORIZED]))
                ->then
                    ->boolean($this->testedInstance->isSuccess())
                        ->isTrue('isSuccess')

                    ->boolean($this->testedInstance->isNotSuccess())
                        ->isFalse('isNotSuccess')

                    ->boolean($this->testedInstance->isError())
                        ->isFalse('isError')

                    ->boolean($this->testedInstance->isNotError())
                        ->isTrue('isNotError')
        ;

        foreach ($noks as $status) {
            $this
                ->assert('Authorization only, "' . $status->value . '" is an error')
                    ->given($this->newTestedInstance)
                    ->and($this->testedInstance->hydrate(['capture' => false, 'status' => $status]))
                    ->then
                        ->boolean($this->testedInstance->isSuccess())
                            ->isFalse('isSuccess')

                        ->boolean($this->testedInstance->isNotSuccess())
                            ->isTrue('isNotSuccess')

                        ->boolean($this->testedInstance->isError())
                            ->isTrue('isError')

                        ->boolean($this->testedInstance->isNotError())
                            ->isFalse('isNotError')
            ;
        }
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Payment TransactionTrait
     *
     * @dataProvider versionDataProvider
     */
    public function testIssueTaiga7(Stancer\Enum\ApiVersion $version)
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($this->mockConfig($client, $version))

            ->if($response = $this->mockJsonResponse('issue', 'taiga-7'))
            ->and($this->calling($client)->request = $response)

            ->if($this->newTestedInstance('paym_T3xKVkOq17DCjBEHsAefovuJ'))
            ->then
                ->object($this->testedInstance->setStatus(Stancer\Payment\Status::CAPTURE))
                    ->isTestedInstance

                ->object($this->testedInstance->send())
                    ->isTestedInstance
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Payment SearchTrait TransactionTrait
     *
     * @dataProvider versionDataProvider
     */
    public function testList(Stancer\Enum\ApiVersion $version)
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($response = $this->mockJsonResponse('payment', 'list'))
            ->and($this->calling($client)->request = $response)
            ->and($config = $this->mockConfig($client, $version))
            ->and($options = $this->mockRequestOptions($config))

            ->assert('Invalid limit')
                ->exception(function () {
                    testedClass::list(['limit' => 0]);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchLimitException::class)
                    ->message
                        ->isIdenticalTo('Limit must be between 1 and 100.')

                ->exception(function () {
                    testedClass::list(['limit' => 101]);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchLimitException::class)
                    ->message
                        ->isIdenticalTo('Limit must be between 1 and 100.')

                ->exception(function () {
                    testedClass::list(['limit' => uniqid()]);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchLimitException::class)
                    ->message
                        ->isIdenticalTo('Limit must be between 1 and 100.')

            ->assert('Invalid start')
                ->exception(function () {
                    testedClass::list(['start' => -1]);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchStartException::class)
                    ->message
                        ->isIdenticalTo('Start must be a positive integer.')

                ->exception(function () {
                    testedClass::list(['start' => uniqid()]);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchStartException::class)
                    ->message
                        ->isIdenticalTo('Start must be a positive integer.')

            ->assert('No terms')
                ->exception(function () {
                    testedClass::list([]);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchFilterException::class)
                    ->message
                        ->isIdenticalTo('Invalid search filters.')

                ->exception(function () {
                    testedClass::list(['foo' => 'bar']);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchFilterException::class)
                    ->message
                        ->isIdenticalTo('Invalid search filters.')

            ->assert('Invalid created filter')
                ->exception(function () {
                    testedClass::list(['created' => time() + 100]);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchCreationFilterException::class)
                    ->message
                        ->isIdenticalTo('Created must be in the past.')

                ->exception(function () {
                    $date = new \DateTime();
                    $date->add(new \DateInterval('P1D'));

                    testedClass::list(['created' => $date]);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchCreationFilterException::class)
                    ->message
                        ->isIdenticalTo('Created must be in the past.')

                ->exception(function () {
                    testedClass::list(['created' => 0]);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchCreationFilterException::class)
                    ->message
                        ->isIdenticalTo('Created must be a positive integer, a DateTime object or a DatePeriod object.')

                ->exception(function () {
                    testedClass::list(['created' => uniqid()]);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchCreationFilterException::class)
                    ->message
                        ->isIdenticalTo('Created must be a positive integer, a DateTime object or a DatePeriod object.')

            ->assert('Invalid order id filter')
                ->exception(function () {
                    testedClass::list(['order_id' => '']);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchOrderIdFilterException::class)
                    ->message
                        ->isIdenticalTo('A valid order ID must be between 1 and 36 characters.')

                ->exception(function () {
                    testedClass::list(['order_id' => rand(0, PHP_INT_MAX)]);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchOrderIdFilterException::class)
                    ->message
                        ->isIdenticalTo('Order ID must be a string.')

            ->assert('Invalid unique id filter')
                ->exception(function () {
                    testedClass::list(['unique_id' => '']);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchUniqueIdFilterException::class)
                    ->message
                        ->isIdenticalTo('A valid unique ID must be between 1 and 36 characters.')

                ->exception(function () {
                    testedClass::list(['unique_id' => rand(0, PHP_INT_MAX)]);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidSearchUniqueIdFilterException::class)
                    ->message
                        ->isIdenticalTo('Unique ID must be a string.')

            ->assert('Make request')
                ->if($limit = rand(1, 100))
                ->and($start = rand(0, PHP_INT_MAX))
                ->and($orderId = uniqid())
                ->and($created = time() - rand(10, 1000000))
                ->and($uniqueId = uniqid())

                ->and($location = $this->newTestedInstance->getUri())
                ->and($terms1 = [
                    'created' => $created,
                    'limit' => $limit,
                    'start' => $start,
                    'order_id' => $orderId,
                    'unique_id' => $uniqueId,
                ])
                ->and($location1 = $location . '?' . http_build_query($terms1))

                ->and($terms2 = [
                    'created' => $created,
                    'limit' => $limit,
                    'start' => $start + 2, // Based on json sample
                    'order_id' => $orderId,
                    'unique_id' => $uniqueId,
                ])
                ->and($location2 = $location . '?' . http_build_query($terms2))
                ->then
                    ->generator($gen = testedClass::list($terms1))
                        ->yields
                            ->object
                                ->isInstanceOf(testedClass::class)
                                ->toString
                                    ->isIdenticalTo('"paym_JnU7xyTGJvxRWZuxvj78qz7e"') // From json sample

                    ->mock($client)
                        ->call('request')
                            ->withArguments('GET', $location1, $options)
                                ->once
                            ->withArguments('GET', $location2, $options)
                                ->never

                    ->generator($gen)
                        ->yields
                            ->object
                                ->isInstanceOf(testedClass::class)
                                ->toString
                                    ->isIdenticalTo('"paym_p5tjCrXHy93xtVtVqvEJoC1c"') // From json sample
                        ->yields
                            ->object
                                ->isInstanceOf(testedClass::class)
                                ->toString
                                    ->isIdenticalTo('"paym_JnU7xyTGJvxRWZuxvj78qz7e"') // From json sample

                    ->mock($client)
                        ->call('request')
                            ->withArguments('GET', $location1, $options)
                                ->once // Called the first time
                            ->withArguments('GET', $location2, $options)
                                ->once

            ->assert('Empty response')
                ->given($body = [
                    'payments' => [],
                    'range' => [
                        'has_more' => false,
                        'limit' => 10,
                    ],
                ])
                ->and($this->calling($response)->getBody = new Stancer\Http\Stream(json_encode($body)))

                ->if($limit = rand(1, 100))
                ->and($terms = [
                    'limit' => $limit,
                ])
                ->and($query = http_build_query(['limit' => $limit, 'start' => 0]))
                ->and($location = $this->newTestedInstance->getUri() . '?' . $query)
                ->then
                    ->generator($gen = testedClass::list($terms))
                        ->yields
                            ->variable
                                ->isNull

                    ->mock($client)
                        ->call('request')
                            ->withArguments('GET', $location, $options)
                                ->once

            ->assert('Invalid response')
                ->given($this->calling($response)->getBody = new Stancer\Http\Stream(''))

                ->if($limit = rand(1, 100))
                ->and($terms = [
                    'limit' => $limit,
                ])
                ->and($query = http_build_query(['limit' => $limit, 'start' => 0]))
                ->and($location = $this->newTestedInstance->getUri() . '?' . $query)
                ->then
                    ->generator($gen = testedClass::list($terms))
                        ->yields
                            ->variable
                                ->isNull

                    ->mock($client)
                        ->call('request')
                            ->withArguments('GET', $location, $options)
                                ->once
        ;
    }

    /**
     * @tags AbstractObject Card Sepa Payment TransactionTrait
     *
     * @dataProvider cardCurrencyDataProvider
     *
     * @param mixed $currency
     */
    public function testMethodsAllowed($currency)
    {
        $this
            ->given($methods = ['card', 'sepa'])

            ->assert('Should return an empty array as default')
                ->given($this->newTestedInstance)
                ->then
                    ->array($this->testedInstance->getMethodsAllowed())
                        ->isEmpty

            ->assert('Should allow array of strings')
                ->given($this->newTestedInstance)
                ->then
                    ->object($this->testedInstance->setMethodsAllowed($methods))
                        ->isTestedInstance

                    ->array($this->testedInstance->getMethodsAllowed())
                        ->hasSize(2)
                        ->object[0]
                            ->isInstanceOf(Stancer\Payment\MethodsAllowed::class)
                            ->isIdenticalTo(Stancer\Payment\MethodsAllowed::CARD)
                        ->object[1]
                            ->isInstanceOf(Stancer\Payment\MethodsAllowed::class)
                            ->isIdenticalTo(Stancer\Payment\MethodsAllowed::SEPA)

            ->assert('Should only allow known methods')
                ->given($this->newTestedInstance)
                ->and($value = uniqid())
                ->then
                    ->exception(function () use ($value) {
                        $this->testedInstance->setMethodsAllowed([$value]);
                    })
                        ->isInstanceOf(Stancer\Exceptions\InvalidArgumentException::class)
                        ->message
                            ->contains($value)

            ->assert('Should allow to add methods')
                ->given($this->newTestedInstance)
                ->then
                    ->object($this->testedInstance->addMethodsAllowed($methods[0]))
                        ->isTestedInstance

                    ->array($this->testedInstance->getMethodsAllowed())
                        ->hasSize(1)
                        ->object[0]
                            ->isInstanceOf(Stancer\Payment\MethodsAllowed::class)
                            ->isIdenticalTo(Stancer\Payment\MethodsAllowed::CARD)
        ;

        $lower = strtolower($currency);

        if ($lower !== 'eur') {
            $this
                ->assert('Currency can be refused when using SEPA')
                    ->if($this->newTestedInstance)
                    ->and($this->testedInstance->setCurrency($currency))
                    ->then
                        ->exception(function () {
                            $this->testedinstance->addMethodsAllowed('sepa');
                        })
                            ->isInstanceOf(Stancer\Exceptions\InvalidArgumentException::class)
                            ->message
                                ->isIdenticalTo(sprintf('You can not use "%s" method with "%s" currency.', 'sepa', $lower))

                    ->if($this->newTestedInstance)
                    ->and($this->testedInstance->setCurrency($currency))
                    ->then
                        ->exception(function () use ($methods) {
                            $this->testedinstance->setMethodsAllowed($methods);
                        })
                            ->isInstanceOf(Stancer\Exceptions\InvalidArgumentException::class)
                            ->message
                                ->isIdenticalTo(sprintf('You can not use "%s" method with "%s" currency.', 'sepa', $lower))
            ;
        }
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Card Payment TransactionTrait
     *
     * @dataProvider versionDataProvider
     */
    public function testPay(Stancer\Enum\ApiVersion $version)
    {
        $this
            ->given($client = new mock\GuzzleHttp\Client())
            ->and($response = new mock\GuzzleHttp\Psr7\Response())
            ->and($this->calling($client)->request = $response)
            ->and($this->mockConfig($client, $version))

            ->then
                ->assert('Pay with card')
                    ->if($card = new Stancer\Card())
                    ->and($card->setCvc($this->getRandomCvc()))
                    ->and($card->setExpMonth($this->getRandomMonth()))
                    ->and($card->setExpYear($this->getRandomExpYear()))
                    ->and($card->setName(uniqid()))
                    ->and($card->setNumber('4111111111111111'))
                    ->and($card->setZipCode(substr(uniqid(), 0, rand(2, 8))))

                    ->if($this->mockJsonResponse('payment', 'create-card', $response))
                    ->and($obj = null)
                    ->then
                    ->when(function () use (&$obj, $card) {
                        $obj = $this->newTestedInstance->pay($this->getRandomAmount(), 'EUR', $card);
                    })
                            ->error()
                                ->withType(E_USER_DEPRECATED)
                                ->exists()

                        ->object($obj)
                            ->isTestedInstance

                        ->mock($client)
                            ->call('request')
                                ->atLeastOnce

                ->assert('Pay with SEPA')
                    ->if($sepa = new Stancer\Sepa())
                    ->and($sepa->setBic('DEUTDEFF')) // Thx Wikipedia
                    ->and($sepa->setIban('DE91 1000 0000 0123 4567 89')) // Thx Wikipedia
                    ->and($sepa->setName(uniqid()))

                    ->if($this->mockJsonResponse('payment', 'create-sepa', $response))
                    ->and($obj = null)
                    ->then
                        ->when(function () use (&$obj, $sepa) {
                            $obj = $this->newTestedInstance->pay($this->getRandomAmount(), 'EUR', $sepa);
                        })
                            ->error()
                                ->withType(E_USER_DEPRECATED)
                                ->exists()

                        ->object($obj)
                            ->isTestedInstance

                        ->mock($client)
                            ->call('request')
                                ->once
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Payment TransactionTrait
     *
     * @dataProvider versionDataProvider
     */
    public function testPost_capture(Stancer\Enum\ApiVersion $version)
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($config = $this->mockConfig($client, $version))
            ->given($this->newTestedInstance->setAmount(100))
            ->and($this->testedInstance->setCurrency('EUR'))

                ->assert('Does not allow capture new payment')
                    ->exception(function () {
                        $this->testedInstance->capture();
                    })
                    ->isInstanceOf(Stancer\Exceptions\BadRequestException::class)
                        ->message
                            ->isEqualTo('The Payment must be authorized to be captured.')

            ->given($response = $this->mockJsonResponse('payment', 'refused'))
            ->and($this->calling($client)->request = $response)

                ->assert('Does not allow capture not authorized payment.')

                    ->object($this->testedInstance->send())
                        ->isTestedInstance

                    ->object($this->testedInstance->getStatus())
                        ->isEqualTo(Stancer\Payment\Status::REFUSED)

                    ->exception(function () {
                        $this->testedInstance->capture();
                    })

                    ->isInstanceOf(Stancer\Exceptions\BadRequestException::class)
                        ->message
                            ->isIdenticalTo('The Payment must be authorized to be captured.')

            ->given($authorizeresponse = $this->mockJsonResponse('payment', 'authorized'))
            ->and($this->calling($client)->request = $authorizeresponse)
            ->and($this->newTestedInstance->setAmount(300))
            ->and($this->testedInstance->setCurrency('EUR'))

                ->assert('Capture an authorize payment')
                    ->object($this->testedInstance->send())
                        ->isTestedInstance
                    ->object($this->testedInstance->getStatus())
                        ->isEqualTo(Stancer\Payment\Status::AUTHORIZED)
                    ->boolean($this->testedInstance->getCapture())
                        ->isFalse()

                ->then
                    ->given($captureResponse = $this->mockJsonResponse('payment', 'captured'))
                    ->and($this->calling($client)->request = $captureResponse)
                    ->and($location = $this->testedInstance->uri . '/capture')
                    ->and($options = $this->mockRequestOptions($config, [
                        'body' => json_encode([
                            'id' => 'paym_SKMLflt8NBATuiUzgvTYqsw5',
                        ]),
                    ]))
                    ->object($this->testedInstance->capture())
                            ->isTestedInstance
                    ->mock($client)
                        ->call('request')
                            ->withArguments('POST', $location, $options)
                                ->once

                    ->object($this->testedInstance->getStatus())
                        ->isInstanceOf(Stancer\Payment\Status::class)
                        ->isEqualTo(Stancer\Payment\Status::TO_CAPTURE)
                    ->boolean($this->testedInstance->getCapture())
                            ->isTrue()
        ;
    }

    /**
     * @tags test AbstractObject AmountTrait AliasTrait Payment TransactionTrait Refund
     *
     * @dataProvider versionDataProvider
     */
    public function testGetRefund(Stancer\Enum\ApiVersion $version)
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($config = $this->mockConfig($client, $version))
            ->and($options = $this->mockRequestOptions($config))

            ->if($paymentData = $this->getFixtureData('payment', 'refunded_payment'))
            ->if($response = $this->mockJsonResponse('payment', 'refund_list'))
            ->and($this->calling($client)->request = $response)

            ->then
                ->given($this->newTestedInstance($id = 'paym_' . $this->getRandomString(24)))
                ->and($this->testedInstance->hydrate($paymentData))
                ->and($location = $this->testedInstance->uri . '/refunds')

                ->assert('Refund in V2 call the API')
                    ->array($refundList = $this->testedInstance->getRefunds())
                            ->object($refundList[0])
                                ->isInstanceOf(Stancer\Refund::class)
                                ->integer($refundList[0]->amount)
                                    ->isEqualTo(2500)
                                ->string($refundList[0]->currency)
                                    ->isIdenticalTo('eur')
                                ->object($refundList[0]->status)
                                    ->isIdenticalTo(Stancer\Refund\Status::TO_REFUND)
                                ->string($refundList[0]->id)
                                    ->isIdenticalTo('refd_J0r3rHzPaaXU2lBLkDFxpqpw')

                            ->object($refundList[1])
                                ->isInstanceOf(Stancer\Refund::class)
                                ->integer($refundList[1]->amount)
                                    ->isEqualTo(3021)
                                ->string($refundList[1]->currency)
                                    ->isIdenticalTo('eur')
                                ->object($refundList[1]->status)
                                    ->isIdenticalTo(Stancer\Refund\Status::TO_REFUND)
                                ->string($refundList[1]->id)
                                    ->isIdenticalTo('refd_ae1pJ2wdty6mGiRTTQ1FWw0V')
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Payment TransactionTrait
     *
     * @dataProvider versionDataProvider
     */
    public function testSend_exceptions(Stancer\Enum\ApiVersion $version)
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($this->mockConfig($client, $version))

            ->if($response = new mock\Stancer\Http\Response(200))
            ->and($this->calling($client)->request = $response)

            ->if($this->newTestedInstance)
            ->then
                ->exception(function () {
                    $this->testedInstance->send();
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidAmountException::class)

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($this->getRandomAmount()))
            ->and($this->testedInstance->setCurrency($this->cardCurrencyDataProvider(true)))
            ->then
                ->object($this->testedInstance->send())
                    ->isTestedInstance

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount(0))
            ->and($this->testedInstance->setCurrency($this->cardCurrencyDataProvider(true)))
            ->and($this->testedInstance->setCapture(false))
            ->then
                ->object($this->testedInstance->send())
                    ->isTestedInstance

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount(0))
            ->and($this->testedInstance->setCurrency($this->cardCurrencyDataProvider(true)))
            ->and($this->testedInstance->setCapture(true))
            ->then
                ->exception(function () {
                    $this->testedInstance->send();
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidAmountException::class)
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Payment Sepa TransactionTrait
     *
     * @dataProvider versionDataProvider
     */
    public function testSend_withSepa(Stancer\Enum\ApiVersion $version)
    {
        $this
            ->given($client = new mock\GuzzleHttp\Client())
            ->and($config = $this->mockConfig($client, $version))

            ->if($response = $this->mockJsonResponse('payment', 'create-sepa'))
            ->and($this->calling($client)->request = $response)

            ->if($sepa = new Stancer\Sepa())
            ->and($sepa->setBic('DEUTDEFF')) // Thx Wikipedia
            ->and($sepa->setIban('DE91 1000 0000 0123 4567 89')) // Thx Wikipedia
            ->and($sepa->setName(uniqid()))

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($this->getRandomAmount()))
            ->and($this->testedInstance->setSepa($sepa))
            ->and($this->testedInstance->setCurrency('EUR'))
            ->and($this->testedInstance->setDescription(uniqid()))
            ->and($this->testedInstance->setOrderId(uniqid()))

            ->if($logger = new mock\Stancer\Core\Logger())
            ->and($config->setLogger($logger))
            ->and($logMessage = 'Payment of 1.00 eur with IBAN "2606" / BIC "ILADFRPP"')

            ->and($options = $this->mockRequestOptions($config, [
                'body' => json_encode($this->testedInstance),
            ]))
            ->and($location = $this->testedInstance->getUri())
            ->then
                ->variable($this->testedInstance->getId())
                    ->isNull
                ->object($this->testedInstance->send())
                    ->isTestedInstance

                ->mock($client)
                    ->call('request')
                        ->withArguments('POST', $location, $options)
                            ->once

                ->mock($logger)
                    ->call('info')->withArguments($logMessage)->once

                // Payment object
                ->string($this->testedInstance->getId())
                    ->isIdenticalTo('paym_5IptC9R1Wu2wKBR5cjM2so7k')

                ->dateTime($this->testedInstance->getCreationDate())
                    ->isEqualTo(new \DateTime('@1538564504'))

                ->integer($this->testedInstance->getAmount())
                    ->isIdenticalTo(100)

                ->object($this->testedInstance->getSepa())
                    ->isInstanceOf($sepa)

                ->enum($this->testedInstance->getCurrency())
                    ->isIdenticalTo(Stancer\Currency::EUR)

                ->string($this->testedInstance->getDescription())
                    ->isIdenticalTo('le test restfull v1')

                ->variable($this->testedInstance->getOrderId())
                    ->isNull

                // Sepa object
                ->string($sepa->getId())
                    ->isIdenticalTo('sepa_oazGliEo6BuqUlyCzE42hcNp')

                ->string($sepa->getBic())
                    ->isIdenticalTo('ILADFRPP')

                ->string($sepa->getLast4())
                    ->isIdenticalTo('2606')

                ->string($sepa->getName())
                    ->isIdenticalTo('David Coaster')
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Auth Card Payment TransactionTrait
     *
     * @dataProvider versionAuthReturnUrlProvider
     */
    public function testSend_authenticatedPayment(Stancer\Enum\ApiVersion $version, callable $auth)
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($config = $this->mockConfig($client, $version))

            ->if($response = $this->mockJsonResponse('payment', 'create-card-auth'))
            ->and($this->calling($client)->request = $response)

            ->if($ip = $this->ipDataProvider(true))
            ->and($port = rand(1, 65535))
            ->and($this->function->getenv = function ($varname) use ($ip, $port) {
                $name = strtolower($varname);

                if ($name === 'remote_addr') {
                    return $ip;
                }

                if ($name === 'remote_port') {
                    return $port;
                }

                return null;
            })

            ->if($amount = $this->getRandomAmount())
            ->and($currency = $this->cardCurrencyDataProvider(true))
            ->and($description = uniqid())
            ->and($url = 'https://www.example.org?' . uniqid())

            ->if($card = new Stancer\Card('card_' . $this->getRandomString(24)))

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($amount))
            ->and($this->testedInstance->setAuth($url))
            ->and($this->testedInstance->setCard($card))
            ->and($this->testedInstance->setCurrency($currency))
            ->and($this->testedInstance->setDescription($description))

            ->and($json = json_encode([
                'amount' => $amount,
                'auth' => $auth($url),
                'card' => $card->getId(),
                'currency' => strtolower($currency),
                'description' => $description,
                'device' => [
                    'ip' => $ip,
                    'port' => $port,
                ],
            ]))
            ->and($options = $this->mockRequestOptions($config, [
                'body' => $json,
            ]))
            ->and($location = $this->testedInstance->getUri())

            ->then
                ->variable($this->testedInstance->getId())
                    ->isNull

                ->object($this->testedInstance->send())
                    ->isTestedInstance

                ->mock($client)
                    ->call('request')
                        ->withArguments('POST', $location, $options)
                            ->once

                // Payment object
                ->string($this->testedInstance->getId())
                    ->isIdenticalTo('paym_RMLytyx2xLkdXkATKSxHOlvC')

                ->dateTime($this->testedInstance->getCreationDate())
                    ->isEqualTo(new \DateTime('@1567094428'))

                ->integer($this->testedInstance->getAmount())
                    ->isIdenticalTo(1337)

                ->object($this->testedInstance->getCard())
                    ->isIdenticalTo($card)

                ->enum($this->testedInstance->getCurrency())
                    ->isIdenticalTo(Stancer\Currency::EUR)

                ->string($this->testedInstance->getDescription())
                    ->isIdenticalTo('Auth test')

                // Card object
                ->string($card->getBrand())
                    ->isIdenticalTo('mastercard')

                ->string($card->getCountry())
                    ->isIdenticalTo('US')

                ->integer($card->getExpMonth())
                    ->isIdenticalTo(2)

                ->integer($card->getExpYear())
                    ->isIdenticalTo(2020)

                ->string($card->getId())
                    ->isIdenticalTo('card_xognFbZs935LMKJYeHyCAYUd')

                ->string($card->getLast4())
                    ->isIdenticalTo('4444')

                // Auth object
                ->object($auth = $this->testedInstance->getAuth())
                    ->isInstanceOf(Stancer\Auth::class)

                ->string($auth->getReturnUrl())
                    ->isIdenticalTo('https://www.free.fr')

                ->enum($auth->getStatus())
                    ->isIdenticalTo(Stancer\Auth\Status::AVAILABLE)

                // Device object
                ->object($device = $this->testedInstance->getDevice())
                    ->isInstanceOf(Stancer\Device::class)

                ->string($device->getIp())
                    ->isIdenticalTo('212.27.48.10')

                ->integer($device->getPort())
                    ->isEqualTo(1337)

                ->string($device->getHttpAccept())
                    ->isIdenticalTo('text/html')
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Auth Card Payment TransactionTrait
     *
     * @dataProvider versionAuthReturnUrlProvider
     *
     * @param mixed $version
     * @param mixed $authjson
     */
    public function testSend_fullyCustomAuthenticatedPayment($version, $authjson)
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($config = $this->mockConfig($client, $version))

            ->if($response = $this->mockJsonResponse('payment', 'create-card-auth'))
            ->and($this->calling($client)->request = $response)

            ->if($amount = $this->getRandomAmount())
            ->and($currency = $this->cardCurrencyDataProvider(true))
            ->and($description = uniqid())
            ->and($url = 'https://www.example.org?' . uniqid())

            ->if($auth = new Stancer\Auth())
            ->and($auth->setReturnUrl($url))

            ->if($ip = $this->ipDataProvider(true))
            ->and($port = rand(1, 65535))
            ->and($device = new Stancer\Device(['ip' => $ip, 'port' => $port]))

            ->if($card = new Stancer\Card('card_' . $this->getRandomString(24)))

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($amount))
            ->and($this->testedInstance->setAuth($auth))
            ->and($this->testedInstance->setCard($card))
            ->and($this->testedInstance->setCurrency($currency))
            ->and($this->testedInstance->setDescription($description))
            ->and($this->testedInstance->setDevice($device))

            ->and($json = json_encode([
                'amount' => $amount,
                'auth' => $version === Stancer\Enum\ApiVersion::VERSION_1 ? $auth : true,
                'card' => $card->getId(),
                'currency' => strtolower($currency),
                'description' => $description,
                'device' => [
                    'ip' => $ip,
                    'port' => $port,
                ],
            ]))
            ->and($options = $this->mockRequestOptions($config, [
                'body' => $json,
            ]))
            ->and($location = $this->testedInstance->getUri())

            ->then
                ->variable($this->testedInstance->getId())
                    ->isNull

                ->object($this->testedInstance->send())
                    ->isTestedInstance

                ->mock($client)
                    ->call('request')
                        ->withArguments('POST', $location, $options)
                            ->once

                // Payment object
                ->string($this->testedInstance->getId())
                    ->isIdenticalTo('paym_RMLytyx2xLkdXkATKSxHOlvC')

                ->dateTime($this->testedInstance->getCreationDate())
                    ->isEqualTo(new \DateTime('@1567094428'))

                ->integer($this->testedInstance->getAmount())
                    ->isIdenticalTo(1337)

                ->object($this->testedInstance->getCard())
                    ->isIdenticalTo($card)

                ->enum($this->testedInstance->getCurrency())
                    ->isIdenticalTo(Stancer\Currency::EUR)

                ->string($this->testedInstance->getDescription())
                    ->isIdenticalTo('Auth test')

                // Card object
                ->string($card->getBrand())
                    ->isIdenticalTo('mastercard')

                ->string($card->getCountry())
                    ->isIdenticalTo('US')

                ->integer($card->getExpMonth())
                    ->isIdenticalTo(2)

                ->integer($card->getExpYear())
                    ->isIdenticalTo(2020)

                ->string($card->getId())
                    ->isIdenticalTo('card_xognFbZs935LMKJYeHyCAYUd')

                ->string($card->getLast4())
                    ->isIdenticalTo('4444')

                // Auth object
                ->object($this->testedInstance->getAuth())
                    ->isIdenticalTo($auth)

                ->string($auth->getReturnUrl())
                    ->isIdenticalTo('https://www.free.fr')

                ->enum($auth->getStatus())
                    ->isIdenticalTo(Stancer\Auth\Status::AVAILABLE)

                // Device object
                ->object($this->testedInstance->getDevice())
                    ->isIdenticalTo($device)

                ->string($device->getIp())
                    ->isIdenticalTo('212.27.48.10')

                ->integer($device->getPort())
                    ->isEqualTo(1337)

                ->string($device->getHttpAccept())
                    ->isIdenticalTo('text/html')
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Auth Payment TransactionTrait
     *
     * @dataProvider versionAuthStatusProvider
     *
     * @param mixed $authjson
     */
    public function testSend_authenticationAndPaymentPage(Stancer\Enum\ApiVersion $version, $authjson)
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($config = $this->mockConfig($client, $version))

            ->if($response = $this->mockJsonResponse('payment', 'create-no-method-auth'))
            ->and($this->calling($client)->request = $response)

            ->if($amount = $this->getRandomAmount())
            ->and($currency = $this->cardCurrencyDataProvider(true))
            ->and($description = uniqid())

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($amount))
            ->and($this->testedInstance->setAuth(true))
            ->and($this->testedInstance->setCurrency($currency))
            ->and($this->testedInstance->setDescription($description))

            ->and($json = json_encode([
                'amount' => $amount,
                'auth' => $authjson,
                'currency' => strtolower($currency),
                'description' => $description,
            ]))
            ->and($options = $this->mockRequestOptions($config, [
                'body' => $json,
            ]))
            ->and($location = $this->testedInstance->getUri())
            ->then
                ->variable($this->testedInstance->getId())
                    ->isNull
                ->object($this->testedInstance->send())
                    ->isTestedInstance

                ->mock($client)
                    ->call('request')
                        ->withArguments('POST', $location, $options)
                            ->once

                // Payment object
                ->string($this->testedInstance->getId())
                    ->isIdenticalTo('paym_RMLytyx2xLkdXkATKSxHOlvC')

                ->dateTime($this->testedInstance->getCreationDate())
                    ->isEqualTo(new \DateTime('@1567094428'))

                ->integer($this->testedInstance->getAmount())
                    ->isIdenticalTo(1337)

                ->enum($this->testedInstance->getCurrency())
                    ->isIdenticalTo(Stancer\Currency::EUR)

                ->string($this->testedInstance->getDescription())
                    ->isIdenticalTo('Auth test')

                ->variable($this->testedInstance->getCard())
                    ->isNull

                ->variable($this->testedInstance->getSepa())
                    ->isNull

                ->variable($this->testedInstance->getMethod())
                    ->isNull

                ->variable($this->testedInstance->getStatus())
                    ->isNull

                ->object($auth = $this->testedInstance->getAuth())
                    ->isInstanceOf(Stancer\Auth::class)

                ->variable($auth->getRedirectUrl())
                    ->isNull

                ->variable($auth->getReturnUrl())
                    ->isNull

                ->variable($auth->getStatus())
                    ->isIdenticalTo(Stancer\Auth\Status::REQUESTED)
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Payment TransactionTrait
     *
     * @dataProvider versionDataProvider
     *
     * @param mixed $version
     */
    public function testSend_status($version)
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($config = $this->mockConfig($client, $version))

            ->if($response = $this->mockJsonResponse('payment', 'create-no-method'))
            ->and($this->calling($client)->request = $response)

            ->if($customer = new Stancer\Customer())
            ->and($customer->setName(uniqid()))
            ->and($customer->setEmail(uniqid() . '@example.org'))
            ->and($customer->setMobile(uniqid()))

            ->if($amount = $this->getRandomAmount())
            ->and($currency = $this->cardCurrencyDataProvider(true))

            ->if($card = new Stancer\Card())
            ->and($card->setCvc($this->getRandomCvc()))
            ->and($card->setExpMonth($this->getRandomMonth()))
            ->and($card->setExpYear($this->getRandomExpYear()))
            ->and($card->setNumber('4111111111111111'))

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($amount))
            ->and($this->testedInstance->setCurrency($currency))
            ->and($this->testedInstance->setCustomer($customer))
            ->and($this->testedInstance->setDescription(uniqid()))
            ->and($this->testedInstance->setOrderId(uniqid()))
            ->and($this->testedInstance->send())

            ->if($status = Stancer\Payment\Status::AUTHORIZE)

            ->and($options = $this->mockRequestOptions($config, [
                'body' => json_encode(['status' => $status]),
            ]))
            ->and($location = $this->testedInstance->getUri())
            ->then
                ->object($this->testedInstance->setStatus($status)->send())
                    ->isTestedInstance

                ->mock($client)
                    ->call('request')
                        ->withArguments('PATCH', $location, $options)
                            ->once
                ->variable($this->testedInstance->getAuth()->getId())
                    ->isNull
        ;
    }

    /**
     * @tags AbstractObject AmountTrait Payment
     */
    public function testSetAmount()
    {
        $this
            ->assert('0 is valid')
                ->object($this->newTestedInstance->setAmount(0))
                    ->isTestedInstance
                ->integer($this->testedInstance->getAmount())
                    ->isEqualTo(0)

                ->boolean($this->testedInstance->isModified())
                    ->isTrue

                ->array($this->testedInstance->jsonSerialize())
                    ->hasSize(1)
                    ->hasKey('amount')
                    ->integer['amount']
                        ->isEqualTo(0)

            ->assert('49 is not a valid amount')
                ->exception(function () {
                    $this->newTestedInstance->setAmount(49);
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidAmountException::class)
                    ->message
                        ->isIdenticalTo('Amount must be greater than or equal to 50.')

                ->boolean($this->testedInstance->isModified())
                    ->isFalse

            ->assert('50 is valid')
                ->object($this->newTestedInstance->setAmount(50))
                    ->isTestedInstance
                ->integer($this->testedInstance->getAmount())
                    ->isEqualTo(50)

                ->boolean($this->testedInstance->isModified())
                    ->isTrue

                ->array($this->testedInstance->jsonSerialize())
                    ->hasSize(1)
                    ->hasKey('amount')
                    ->integer['amount']
                        ->isEqualTo(50)

            ->assert('random value')
                ->object($this->newTestedInstance->setAmount($amount = $this->getRandomAmount(999999)))
                    ->isTestedInstance
                ->integer($this->testedInstance->getAmount())
                    ->isEqualTo($amount)

                ->boolean($this->testedInstance->isModified())
                    ->isTrue

                ->array($this->testedInstance->jsonSerialize())
                    ->hasSize(1)
                    ->hasKey('amount')
                    ->integer['amount']
                        ->isEqualTo($amount)

            ->assert('Beware of the unexpected floating number')
                ->object($this->newTestedInstance->setAmount(34.8 * 100))
                    ->isTestedInstance

                ->integer($this->testedInstance->getAmount())
                    ->isEqualTo(3480)
        ;
    }

    /**
     * @tags AbstractObject AliasTrait Auth Payment
     *
     * @dataProvider versionDataProvider
     */
    public function testSetAuth(Stancer\Enum\ApiVersion $version)
    {
        $this
            ->given(Stancer\Config::init([])->setVersion($version))
            ->assert('With an Auth object')
                ->if($auth = new Stancer\Auth())
                ->and($this->newTestedInstance)
                ->then
                    ->variable($this->testedInstance->getAuth())
                        ->isNull

                    ->object($this->testedInstance->setAuth($auth))
                        ->isTestedInstance

                    ->object($this->testedInstance->getAuth())
                        ->isIdenticalTo($auth)

            ->assert('With an URL')
                ->if($https = 'https://www.example.org?' . uniqid())
                ->and($http = 'http://www.example.org?' . uniqid())
                ->and($this->newTestedInstance)
                ->then
                    ->variable($this->testedInstance->getAuth())
                        ->isNull

                    ->object($this->testedInstance->setAuth($https))
                        ->isTestedInstance

                    ->object($this->testedInstance->getAuth())
                        ->isInstanceOf(Stancer\Auth::class)

                    ->string($this->testedInstance->getAuth()->getReturnUrl())
                        ->isIdenticalTo($https)

                    ->enum($this->testedInstance->getAuth()->getStatus())
                        ->isIdenticalTo(Stancer\Auth\Status::REQUEST)

                    ->exception(function () use ($http) {
                        $this->testedInstance->setAuth($http);
                    })
                        ->isInstanceOf(Stancer\Exceptions\InvalidUrlException::class)
                        ->message
                            ->isIdenticalTo('You must provide an HTTPS URL.')

            ->assert('With a true value')
                ->if($this->newTestedInstance)
                ->then
                    ->variable($this->testedInstance->getAuth())
                        ->isNull

                    ->object($this->testedInstance->setAuth(true))
                        ->isTestedInstance

                    ->object($this->testedInstance->getAuth())
                        ->isInstanceOf(Stancer\Auth::class)

                    ->variable($this->testedInstance->getAuth()->getReturnUrl())
                        ->isNull

                    ->enum($this->testedInstance->getAuth()->getStatus())
                        ->isIdenticalTo(Stancer\Auth\Status::REQUEST)

            ->assert('With false')
                ->if($this->newTestedInstance)
                ->then
                    ->variable($this->testedInstance->getAuth())
                        ->isNull

                    ->object($this->testedInstance->setAuth(false))
                        ->isTestedInstance

                    ->variable($this->testedInstance->getAuth())
                        ->isNull
        ;
    }

    /**
     * @tags AbstractObject Card Payment
     */
    public function testSetCard()
    {
        $this
            ->if($card = new Stancer\Card())
            ->and($this->newTestedInstance)
            ->then
                ->variable($this->testedInstance->getCard())
                    ->isNull

                ->variable($this->testedInstance->getMethod())
                    ->isNull

                ->object($this->testedInstance->setCard($card))
                    ->isTestedInstance

                ->object($this->testedInstance->getCard())
                    ->isIdenticalTo($card)

                ->string($this->testedInstance->getMethod())
                    ->isIdenticalTo('card')
        ;
    }

    /**
     * @tags AbstractObject TransactionTrait
     *
     * @dataProvider cardCurrencyDataProvider
     *
     * @param mixed $currency
     */
    public function testSetCurrency($currency)
    {
        $this
            ->given($fakeCurrency = uniqid())
            ->and($upper = strtoupper($currency))
            ->and($lower = strtolower($currency))
            ->then
                ->assert('Valid currency : ' . $upper)
                    ->variable($this->newTestedInstance->getCurrency())
                        ->isNull

                    ->object($this->testedInstance->setCurrency($upper))
                        ->isTestedInstance

                    ->enum($this->testedInstance->getCurrency())
                        ->isIdenticalTo(Stancer\Currency::from($lower))

                    ->boolean($this->testedInstance->isModified())
                        ->isTrue

                    ->array($this->testedInstance->jsonSerialize())
                        ->hasSize(1)
                        ->hasKey('currency')
                        ->string['currency']
                            ->isIdenticalTo($lower)

                ->assert('Valid currency : ' . $lower)
                    ->object($this->newTestedInstance->setCurrency($lower))
                        ->isTestedInstance

                    ->enum($this->testedInstance->getCurrency())
                        ->isIdenticalTo(Stancer\Currency::from($lower))

                    ->boolean($this->testedInstance->isModified())
                        ->isTrue

                    ->array($this->testedInstance->jsonSerialize())
                        ->hasSize(1)
                        ->hasKey('currency')
                        ->string['currency']
                            ->isIdenticalTo($lower)

                ->assert('Invalid currency')
                    ->exception(function () use ($fakeCurrency) {
                        $this->newTestedInstance->setCurrency($fakeCurrency);
                    })
                        ->isInstanceOf(Stancer\Exceptions\InvalidCurrencyException::class)
                        ->message
                            ->contains('"' . $fakeCurrency . '" is not a valid currency,')
                            ->contains(' please use one of the following: ')
                            ->contains($lower)

                    ->boolean($this->testedInstance->isModified())
                        ->isFalse
        ;

        if ($lower !== 'eur') {
            $this
                ->assert('Currency can be refused when using SEPA')
                    ->if($this->newTestedInstance)
                    ->and($this->testedInstance->addMethodsAllowed('sepa'))
                    ->then
                        ->exception(function () use ($currency) {
                            $this->testedInstance->setCurrency($currency);
                        })
                            ->isInstanceOf(Stancer\Exceptions\InvalidCurrencyException::class)
                            ->message
                                ->isIdenticalTo(sprintf('You can not use "%s" currency with "%s" method.', $lower, 'sepa'))
            ;
        }
    }

    /**
     * @tags AbstractObject Payment
     */
    public function testSetDescription()
    {
        $description = '';

        for ($idx = 0; $idx < 70; $idx++) {
            $length = strlen($description);

            if ($length < 3 || $length > 64) {
                $this
                    ->assert($length . ' characters => Not valid')
                        ->exception(function () use ($description) {
                            $this->newTestedInstance->setDescription($description);
                        })
                            ->isInstanceOf(Stancer\Exceptions\InvalidDescriptionException::class)
                            ->message
                                ->isIdenticalTo('A valid description must be between 3 and 64 characters.')

                        ->boolean($this->testedInstance->isModified())
                            ->isFalse
                ;
            } else {
                $this
                    ->assert($length . ' characters => Valid')
                        ->object($this->newTestedInstance->setDescription($description))
                            ->isTestedInstance

                        ->string($this->testedInstance->getDescription())
                            ->isIdenticalTo($description)

                        ->boolean($this->testedInstance->isModified())
                            ->isTrue

                        ->array($this->testedInstance->jsonSerialize())
                            ->hasSize(1)
                            ->hasKey('description')
                            ->string['description']
                                ->isEqualTo($description)
                ;
            }

            $description .= chr(rand(65, 90));
        }
    }

    /**
     * @tags AbstractObject Payment Sepa
     */
    public function testSetSepa()
    {
        $this
            ->if($sepa = new Stancer\Sepa())
            ->and($this->newTestedInstance)
            ->then
                ->variable($this->testedInstance->getSepa())
                    ->isNull

                ->variable($this->testedInstance->getMethod())
                    ->isNull

                ->object($this->testedInstance->setSepa($sepa))
                    ->isTestedInstance

                ->object($this->testedInstance->getSepa())
                    ->isIdenticalTo($sepa)

                ->string($this->testedInstance->getMethod())
                    ->isIdenticalTo('sepa')
        ;
    }

    /**
     * @tags AbstractObject Address Payment
     */
    public function testShippingAddress()
    {
        $this
            ->given($this->newTestedInstance)
            ->then
            ->assert('Full new address')
                ->if($address = new Stancer\Address())
                ->and($address->setCity($this->getRandomString(1, 50)))
                ->and($address->setCountry($this->getRandomString(2)))
                ->and($address->setLine1($this->getRandomString(1, 50)))
                ->and($address->setLine2($this->getRandomString(1, 50)))
                ->and($address->setLine3($this->getRandomString(1, 50)))
                ->and($address->setMetadata([$this->getRandomString(1, 50)]))
                ->and($address->setState($this->getRandomString(1, 3)))
                ->and($address->setzipCode($this->getRandomString(1, 16)))

                ->variable($this->newTestedInstance->getShippingAddress())
                    ->isNull

                ->object($this->testedInstance->setShippingAddress($address))
                    ->isTestedInstance

                ->object($this->testedInstance->getShippingAddress())
                    ->isIdenticalTo($address)

            ->given($this->newTestedInstance)
            ->assert('ID address')
                ->if($address = new Stancer\Address('addr_' . $this->getRandomString(24)))

                ->variable($this->testedInstance->getShippingAddress())
                    ->isNull

                ->object($this->testedInstance->setShippingAddress($address))
                    ->isTestedInstance

                ->object($this->testedInstance->getShippingAddress())
                    ->isIdenticalTo($address)
        ;
    }

    /**
     * @tags AbstractObject Payment
     */
    public function testSetOrderId()
    {
        $orderId = '';

        for ($idx = 0; $idx < 40; $idx++) {
            $length = strlen($orderId);

            if ($length < 1 || $length > 36) {
                $this
                    ->assert($length . ' characters => Not valid')
                        ->exception(function () use ($orderId) {
                            $this->newTestedInstance->setOrderId($orderId);
                        })
                            ->isInstanceOf(Stancer\Exceptions\InvalidOrderIdException::class)
                            ->message
                                ->isIdenticalTo('A valid order ID must be between 1 and 36 characters.')

                        ->boolean($this->testedInstance->isModified())
                            ->isFalse
                ;
            } else {
                $this
                    ->assert($length . ' characters => Valid')
                        ->object($this->newTestedInstance->setOrderId($orderId))
                            ->isTestedInstance

                        ->string($this->testedInstance->getOrderId())
                            ->isIdenticalTo($orderId)

                        ->boolean($this->testedInstance->isModified())
                            ->isTrue

                        ->array($this->testedInstance->jsonSerialize())
                            ->hasSize(1)
                            ->hasKey('order_id')
                            ->string['order_id']
                                ->isEqualTo($orderId)
                ;
            }

            $orderId .= chr(rand(65, 90));
        }
    }

    /**
     * @tags AbstractObject AliasTrait Payment PaymentStatus
     */
    public function testSetStatus()
    {
        $this
            ->assert('Can be set with AUTHORIZE, camelCase method')
                ->if($this->newTestedInstance)
                ->then
                    ->variable($this->testedInstance->getStatus())
                        ->isNull

                    ->object($this->testedInstance->setStatus(Stancer\Payment\Status::AUTHORIZE))
                        ->isTestedInstance

                    ->enum($this->testedInstance->getStatus())
                        ->isIdenticalTo(Stancer\Payment\Status::AUTHORIZE)

            ->assert('Can be set with AUTHORIZE, snake_case method')
                ->if($this->newTestedInstance)
                ->then
                    ->variable($this->testedInstance->get_status())
                        ->isNull

                    ->object($this->testedInstance->set_status(Stancer\Payment\Status::AUTHORIZE))
                        ->isTestedInstance

                    ->enum($this->testedInstance->get_status())
                        ->isIdenticalTo(Stancer\Payment\Status::AUTHORIZE)

            ->assert('Can be set with AUTHORIZE, property')
                ->if($this->newTestedInstance)
                ->then
                    ->variable($this->testedInstance->status)
                        ->isNull

                    ->variable($this->testedInstance->status = Stancer\Payment\Status::AUTHORIZE)

                    ->enum($this->testedInstance->status)
                        ->isIdenticalTo(Stancer\Payment\Status::AUTHORIZE)

            ->assert('Can be set with CAPTURE, camelCase method')
                ->if($this->newTestedInstance)
                ->then
                    ->variable($this->testedInstance->getStatus())
                        ->isNull

                    ->object($this->testedInstance->setStatus(Stancer\Payment\Status::CAPTURE))
                        ->isTestedInstance

                    ->enum($this->testedInstance->getStatus())
                        ->isIdenticalTo(Stancer\Payment\Status::CAPTURE)

            ->assert('Can be set with CAPTURE, snake_case method')
                ->if($this->newTestedInstance)
                ->then
                    ->variable($this->testedInstance->get_status())
                        ->isNull

                    ->object($this->testedInstance->set_status(Stancer\Payment\Status::CAPTURE))
                        ->isTestedInstance

                    ->enum($this->testedInstance->get_status())
                        ->isIdenticalTo(Stancer\Payment\Status::CAPTURE)

            ->assert('Can be set with CAPTURE, property')
                ->if($this->newTestedInstance)
                ->then
                    ->variable($this->testedInstance->status)
                        ->isNull

                    ->variable($this->testedInstance->status = Stancer\Payment\Status::CAPTURE)

                    ->enum($this->testedInstance->status)
                        ->isIdenticalTo(Stancer\Payment\Status::CAPTURE)

            ->assert('Can be set with a string, camelCase method')
                ->if($this->newTestedInstance)
                ->then
                    ->variable($this->testedInstance->getStatus())
                        ->isNull

                    ->object($this->testedInstance->setStatus('CAPTURE'))
                        ->isTestedInstance

                    ->enum($this->testedInstance->getStatus())
                        ->isIdenticalTo(Stancer\Payment\Status::CAPTURE)

            ->assert('Can be set with a string, snake_case method')
                ->if($this->newTestedInstance)
                ->then
                    ->variable($this->testedInstance->get_status())
                        ->isNull

                    ->object($this->testedInstance->set_status('capture'))
                        ->isTestedInstance

                    ->enum($this->testedInstance->get_status())
                        ->isIdenticalTo(Stancer\Payment\Status::CAPTURE)

            ->assert('Can be set with a string, property')
                ->if($this->newTestedInstance)
                ->then
                    ->variable($this->testedInstance->status)
                        ->isNull

                    ->variable($this->testedInstance->status = 'CaPTuRe')

                    ->enum($this->testedInstance->status)
                        ->isIdenticalTo(Stancer\Payment\Status::CAPTURE)

            ->assert('Will still not accept anything')
                ->if($this->newTestedInstance)
                ->then
                    ->exception(function () {
                        $this->testedInstance->setStatus(uniqid());
                    })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You only can set `AUTHORIZE`, to ask for an authorization, or `CAPTURE`, to ask for a capture.')
        ;
    }

    /**
     * @tags AbstractObject AliasTrait Payment
     */
    public function testSetUniqueId()
    {
        $uniqueId = '';

        for ($idx = 0; $idx < 40; $idx++) {
            $length = strlen($uniqueId);

            if ($length < 1 || $length > 36) {
                $this
                    ->assert($length . ' characters => Not valid')
                        ->exception(function () use ($uniqueId) {
                            $this->newTestedInstance->setUniqueId($uniqueId);
                        })
                            ->isInstanceOf(Stancer\Exceptions\InvalidUniqueIdException::class)
                            ->message
                                ->isIdenticalTo('A valid unique ID must be between 1 and 36 characters.')

                        ->boolean($this->testedInstance->isModified())
                            ->isFalse
                ;
            } else {
                $this
                    ->assert($length . ' characters => Valid')
                        ->object($this->newTestedInstance->setUniqueId($uniqueId))
                            ->isTestedInstance

                        ->string($this->testedInstance->getUniqueId())
                            ->isIdenticalTo($this->testedInstance->uniqueId)
                            ->isIdenticalTo($this->testedInstance->unique_id)
                            ->isIdenticalTo($uniqueId)

                        ->boolean($this->testedInstance->isModified())
                            ->isTrue

                        ->array($this->testedInstance->jsonSerialize())
                            ->hasSize(1)
                            ->notHasKey('uniqueId')
                            ->hasKey('unique_id')
                            ->string['unique_id']
                                ->isEqualTo($uniqueId)
                ;
            }

            $uniqueId .= chr(rand(65, 90));
        }
    }
    //endregion

    //region API V1 tests

    /**
     * @tags AbstractObject AmountTrait AliasTrait Payment TransactionTrait
     */
    public function testSend_withoutCardOrSepaV1()
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($config = $this->mockConfig($client, Stancer\Enum\ApiVersion::VERSION_1))

            ->if($response = $this->mockJsonResponse('payment', 'create-no-method'))
            ->and($this->calling($client)->request = $response)

            ->if($customer = new Stancer\Customer())
            ->and($customer->setName(uniqid()))
            ->and($customer->setEmail(uniqid() . '@example.org'))
            ->and($customer->setMobile(uniqid()))

            ->if($amount = $this->getRandomAmount())
            ->and($currency = $this->cardCurrencyDataProvider(true))

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($amount))
            ->and($this->testedInstance->setCurrency($currency))
            ->and($this->testedInstance->setCustomer($customer))
            ->and($this->testedInstance->setDescription(uniqid()))
            ->and($this->testedInstance->setOrderId(uniqid()))

            ->if($logger = new mock\Stancer\Core\Logger())
            ->and($config->setLogger($logger))
            ->and($logMessage = 'Payment of 100.00 eur without payment method')

            ->and($options = $this->mockRequestOptions($config, [
                'body' => json_encode($this->testedInstance),
            ]))
            ->and($location = $this->testedInstance->getUri())

            ->then
                ->variable($this->testedInstance->getId())
                    ->isNull
                ->object($this->testedInstance->send())
                    ->isTestedInstance

                ->mock($client)
                    ->call('request')
                        ->withArguments('POST', $location, $options)
                            ->once

                ->mock($logger)
                    ->call('info')->withArguments($logMessage)->once

                // Payment object
                ->string($this->testedInstance->getId())
                    ->isIdenticalTo('paym_pia9ossoqujuFFbX0HdS3FLi')

                ->dateTime($this->testedInstance->getCreationDate())
                    ->isEqualTo(new \DateTime('@1562085759'))

                ->integer($this->testedInstance->getAmount())
                    ->isIdenticalTo(10000)

                ->enum($this->testedInstance->getCurrency())
                    ->isIdenticalTo(Stancer\Currency::EUR)

                ->object($this->testedInstance->getCustomer())
                    ->isIdenticalTo($customer)

                ->string($this->testedInstance->getDescription())
                    ->isIdenticalTo('Test payment without any card or sepa account')

                ->variable($this->testedInstance->getOrderId())
                    ->isNull

                ->variable($this->testedInstance->getCard())
                    ->isNull

                ->variable($this->testedInstance->getSepa())
                    ->isNull

                ->variable($this->testedInstance->getMethod())
                    ->isNull
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Device Payment TransactionTrait
     */
    public function testSend_deviceV1()
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($config = $this->mockConfig($client, Stancer\Enum\ApiVersion::VERSION_1))

            ->if($response = $this->mockJsonResponse('payment', 'create-card'))
            ->and($this->calling($client)->request = $response)

            ->if($port = rand(1, 65535))
            ->and($addr = $this->ipDataProvider(true))
            ->and($url = 'https://www.example.org?' . uniqid())

            ->if($this->function->getenv = false)

            ->if($card = new Stancer\Card())
            ->and($card->setCvc($this->getRandomCvc()))
            ->and($card->setExpMonth($this->getRandomMonth()))
            ->and($card->setExpYear($this->getRandomExpYear()))
            ->and($card->setName(uniqid()))
            ->and($card->setNumber('4111111111111111'))
            ->and($card->setZipCode(substr(uniqid(), 0, rand(2, 8))))

            ->if($customer = new Stancer\Customer())
            ->and($customer->setName(uniqid()))
            ->and($customer->setEmail(uniqid() . '@example.org'))
            ->and($customer->setMobile(uniqid()))

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($this->getRandomAmount()))
            ->and($this->testedInstance->setAuth($url))
            ->and($this->testedInstance->setCard($card))
            ->and($this->testedInstance->setCurrency('EUR'))
            ->and($this->testedInstance->setCustomer($customer))
            ->and($this->testedInstance->setDescription(uniqid()))

            ->and($json = json_encode(
                array_merge(
                    $this->testedInstance->toArray(),
                    [
                        'device' => [
                            'ip' => $addr,
                            'port' => $port,
                        ],
                        'auth' => [
                            'return_url' => $url,
                            'status' => Stancer\Auth\Status::REQUEST,
                        ],
                    ]
                )
            ))

            ->and($options = $this->mockRequestOptions($config, [
                'body' => $json,
            ]))
            ->and($location = $this->testedInstance->getUri())
            ->then
                ->assert('Must have an IP address in env')
                    ->exception(function () {
                        $this->testedInstance->send();
                    })
                        ->isInstanceOf(Stancer\Exceptions\InvalidIpAddressException::class)

                ->assert('Must have an port in env')
                    ->if($this->function->getenv = function ($varname) use ($addr) {
                        $name = strtolower($varname);

                        if ($name === 'remote_addr') {
                            return $addr;
                        }

                        return null;
                    })
                    ->then
                        ->exception(function () {
                            $this->testedInstance->send();
                        })
                            ->isInstanceOf(Stancer\Exceptions\InvalidPortException::class)

                ->assert('Should add a device')
                    ->if($this->function->getenv = function ($varname) use ($addr, $port) {
                        $name = strtolower($varname);

                        if ($name === 'remote_addr') {
                            return $addr;
                        }

                        if ($name === 'remote_port') {
                            return $port;
                        }

                        return null;
                    })
                    ->then
                        ->variable($this->testedInstance->getId())
                            ->isNull
                        ->object($this->testedInstance->send())
                            ->isTestedInstance

                        ->string($this->testedInstance->getId())
                            ->isIdenticalTo('paym_KIVaaHi7G8QAYMQpQOYBrUQE')

                        ->mock($client)
                            ->call('request')
                                ->withArguments('POST', $location, $options)
                                    ->once
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Device Payment
     */
    public function testSend_exceptions_V1()
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($this->mockConfig($client, Stancer\Enum\ApiVersion::VERSION_1))
            ->if($this->newTestedInstance->setAmount($this->getRandomAmount()))
            ->then
                ->exception(function () {
                    $this->testedInstance->send();
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidCurrencyException::class)
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Card Payment TransactionTrait
     */
    public function testSend_withCardV1()
    {
        $this
            ->given($client = new mock\GuzzleHttp\Client())
            ->and($config = $this->mockConfig($client, Stancer\Enum\ApiVersion::VERSION_1))

            ->if($response = $this->mockJsonResponse('payment', 'create-card'))
            ->and($this->calling($client)->request = $response)

            ->if($card = new Stancer\Card())
            ->and($card->setCvc($this->getRandomCvc()))
            ->and($card->setExpMonth($this->getRandomMonth()))
            ->and($card->setExpYear(date('Y') - rand(1, 10)))
            ->and($card->setName(uniqid()))
            ->and($card->setNumber($number = '4111111111111111'))
            ->and($card->setZipCode(substr(uniqid(), 0, rand(2, 8))))

            ->if($customer = new Stancer\Customer())
            ->and($customer->setName(uniqid()))
            ->and($customer->setEmail(uniqid() . '@example.org'))
            ->and($customer->setMobile(uniqid()))

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($this->getRandomAmount()))
            ->and($this->testedInstance->setCard($card))
            ->and($this->testedInstance->setCurrency('EUR'))
            ->and($this->testedInstance->setCustomer($customer))
            ->and($this->testedInstance->setDescription(uniqid()))
            ->and($this->testedInstance->setOrderId(uniqid()))

            ->if($logger = new mock\Stancer\Core\Logger())
            ->and($config->setLogger($logger))
            ->and($logMessage = 'Payment of 1.00 eur with mastercard "4444"')

            ->and($location = $this->testedInstance->getUri())
            ->then
                ->exception(function () {
                    $this->testedInstance->send();
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidExpirationException::class)
                    ->message
                        ->isIdenticalTo('Card expiration is invalid.')

            ->if($card->setExpYear($this->getRandomExpYear()))
            ->and($options = $this->mockRequestOptions($config, [
                'body' => json_encode($this->testedInstance),
            ]))
            ->then
                ->variable($this->testedInstance->getId())
                    ->isNull
                ->object($this->testedInstance->send())
                    ->isTestedInstance

                ->mock($client)
                    ->call('request')
                        ->withArguments('POST', $location, $options)
                            ->once

                ->mock($logger)
                    ->call('info')->withArguments($logMessage)->once

                // Payment object
                ->string($this->testedInstance->getId())
                    ->isIdenticalTo('paym_KIVaaHi7G8QAYMQpQOYBrUQE')

                ->dateTime($this->testedInstance->getCreationDate())
                    ->isEqualTo(new \DateTime('@1538564253'))

                ->integer($this->testedInstance->getAmount())
                    ->isIdenticalTo(100)

                ->object($this->testedInstance->getCard())
                    ->isIdenticalTo($card)

                ->enum($this->testedInstance->getCurrency())
                    ->isIdenticalTo(Stancer\Currency::EUR)

                ->object($this->testedInstance->getCustomer())
                    ->isIdenticalTo($customer)

                ->string($this->testedInstance->getDescription())
                    ->isIdenticalTo('le test restfull v1')

                ->variable($this->testedInstance->getOrderId())
                    ->isNull

                // Card object
                ->string($card->getBrand())
                    ->isIdenticalTo('mastercard')

                ->string($card->getCountry())
                    ->isIdenticalTo('US')

                ->integer($card->getExpMonth())
                    ->isIdenticalTo(2)

                ->integer($card->getExpYear())
                    ->isIdenticalTo(2020)

                ->string($card->getId())
                    ->isIdenticalTo('card_xognFbZs935LMKJYeHyCAYUd')

                ->string($card->getLast4())
                    ->isIdenticalTo('4444')

                ->variable($card->getName())
                    ->isNull

                ->string($card->getNumber())
                    ->isIdenticalTo($number) // Number is unchanged in send process

                ->variable($card->getZipCode())
                    ->isNull
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Payment Refund TransactionTrait
     */
    public function testRefundV1()
    {
        $version = Stancer\Enum\ApiVersion::VERSION_1;
        $this
            ->given($logger = new mock\Stancer\Core\Logger())

            ->if($paymentData = $this->getFixtureData('payment', 'read'))
            ->and($paid = $paymentData['amount'])

            ->if($amount = $this->getRandomAmount($paid - 50))
            ->and($refund1Data = $this->getFixtureData('refund', 'read'))
            ->and($refund1Data['amount'] = $amount)

            ->if($lastPart = $paid - $amount)
            ->and($refund2Data = $this->getFixtureData('refund', 'read'))
            ->and($refund2Data['amount'] = $lastPart)

            ->given($id = $paymentData['id'])
            ->and($tooMuch = rand($paid + 1, 9999))
            ->and($notEnough = rand(1, 49))
            ->then
                ->assert('Without refunds we get an empty array')
                    ->given($client = new mock\Stancer\Http\Client())
                    ->and($config = $this->mockConfig($client, $version))
                    ->and($config->setLogger($logger))
                    ->and($paymentResponse = $this->mockResponse(json_encode($paymentData)))
                    ->if($this->calling($client)->request = $paymentResponse)

                    ->and($this->newTestedInstance($id))
                        ->then
                            ->array($this->testedInstance->getRefunds())
                            ->isEmpty

                ->assert('We can not refund more than paid')
                ->if($this->calling($client)->request = $paymentResponse)
                ->and($this->newTestedInstance($id))
                    ->then
                        ->exception(function () use ($tooMuch) {
                            $this->testedInstance->refund($tooMuch);
                        })
                            ->isInstanceOf(Stancer\Exceptions\InvalidAmountException::class)
                                ->message
                                    ->isIdenticalTo('You are trying to refund (' . sprintf('%.02f', $tooMuch / 100) . ' EUR) more than paid (34.06 EUR).')

                ->assert('Amount must be greater or equal than 50')
                    ->if($this->calling($client)->request = $paymentResponse)
                    ->and($this->newTestedInstance($id))
                    ->then
                        ->exception(function () use ($notEnough) {
                            $this->testedInstance->refund($notEnough);
                        })
                        ->isInstanceOf(Stancer\Exceptions\InvalidAmountException::class)
                            ->message
                                ->isIdenticalTo('Amount must be greater than or equal to 50.')

                ->assert('We can put a refund amount')
                    ->if($this->calling($client)->request = $paymentResponse)
                    ->and($this->calling($paymentResponse)->getBody[2] = new Stancer\Http\Stream(json_encode($refund1Data)))
                    ->and($this->newTestedInstance($id))
                    ->then
                        ->object($this->testedInstance->refund($amount))
                            ->isTestedInstance

                        ->array($refunds = $this->testedInstance->getRefunds())
                            ->object[0]
                                ->isInstanceOf(Stancer\Refund::class)
                            ->size
                                ->isEqualTo(1)

                        ->object($refunds[0]->getPayment())
                            ->isTestedInstance

                        ->integer($refunds[0]->getAmount())
                            ->isIdenticalTo($amount)

                        ->boolean($this->testedInstance->isModified())
                            ->isFalse

                         ->boolean($refunds[0]->isModified())
                            ->isFalse

                        ->mock($logger)
                            ->call('info')
                                ->withArguments(sprintf('Refund of %.02f EUR on payment "%s"', $amount / 100, $id))
                                    ->once

                ->assert('We can not refund more than refundable')
                    ->if($this->calling($client)->request = $paymentResponse)
                    ->and($this->calling($paymentResponse)->getBody[2] = new Stancer\Http\Stream(json_encode($refund1Data)))
                    ->and($this->newTestedInstance($id))
                    ->and($this->testedInstance->refund($amount))
                    ->then
                        ->exception(function () use ($paid) {
                            $this->testedInstance->refund($paid);
                        })
                            ->isInstanceOf(Stancer\Exceptions\InvalidAmountException::class)
                                ->message
                                    ->isIdenticalTo('You are trying to refund (' . sprintf('%.02f', $paid / 100) . ' EUR) more than paid (34.06 EUR with ' . sprintf('%.02f', $amount / 100) . ' EUR already refunded).')

                ->assert('Without amount we will refund all')

                    ->if($this->calling($client)->request = $paymentResponse)
                    ->and($this->calling($paymentResponse)->getBody[2] = new Stancer\Http\Stream(json_encode($refund1Data)))
                    ->and($this->calling($paymentResponse)->getBody[3] = new Stancer\Http\Stream(json_encode($refund2Data)))
                    ->and($this->newTestedInstance($id)->refund($amount))
                    ->then
                        ->object($this->testedInstance->refund())
                            ->isTestedInstance

                        ->array($refunds = $this->testedInstance->getRefunds())
                            ->hasSize(2)
                            ->object[0]
                                ->isInstanceOf(Stancer\Refund::class)
                            ->object[1]
                                ->isInstanceOf(Stancer\Refund::class)

                        ->object($refunds[0]->getPayment())
                            ->isTestedInstance

                        ->integer($refunds[0]->getAmount())
                            ->isIdenticalTo($amount)

                        ->object($refunds[1]->getPayment())
                            ->isTestedInstance

                        ->integer($refunds[1]->getAmount())
                            ->isIdenticalTo($lastPart)

                        ->boolean($this->testedInstance->isModified())
                            ->isFalse

                        ->boolean($refunds[0]->isModified())
                            ->isFalse

                        ->boolean($refunds[1]->isModified())
                            ->isFalse

                        ->mock($logger)
                            ->call('info')
                                ->withArguments(sprintf('Refund of %.02f EUR on payment "%s"', $lastPart / 100, $id))
                                    ->once

                ->assert('We can not refund on unsent payment')
                    ->exception(function () {
                        $this->newTestedInstance->refund();
                    })
                        ->isInstanceOf(Stancer\Exceptions\MissingPaymentIdException::class)
                        ->message
                            ->isIdenticalTo('A payment ID is mandatory. Maybe you forgot to send the payment.')

                ->assert('Should work with methods allowed (internal bug)')

                ->if($response = $this->mockJsonResponses([['payment', 'read-methods-allowed'], ['refund', 'read']]))
                ->and($this->calling($client)->request = $response)
                ->then
                    ->array($this->newTestedInstance($id)->getMethodsAllowed())
                        ->hasSize(2)
                        ->containsValues([Stancer\Payment\MethodsAllowed::CARD, Stancer\Payment\MethodsAllowed::SEPA])

                        ->object($this->testedInstance->refund())
                            ->isTestedInstance
        ;
    }
    //endregion

    //region API V2 tests

    /**
     * @tags AbstractObject AmountTrait AliasTrait Card Payment TransactionTrait
     */
    public function testSend_withCardV2()
    {
        $this
            ->given($client = new mock\GuzzleHttp\Client())
            ->and($config = $this->mockConfig($client, Stancer\Enum\ApiVersion::VERSION_2))

            ->if($response = $this->mockJsonResponse('payment', 'create-card'))
            ->if($cardResponse = $this->mockJsonResponse('payment', 'cardStub'))
            ->if($customerResponse = $this->mockJsonResponse('payment', 'customerStub'))
            ->and($this->calling($client)->request[1] = $cardResponse)
            ->and($this->calling($client)->request[2] = $customerResponse)
            ->and($this->calling($client)->request[3] = $response)

            ->if($card = new Stancer\Card())
            ->and($card->setCvc($this->getRandomCvc()))
            ->and($card->setExpMonth($this->getRandomMonth()))
            ->and($card->setExpYear(date('Y') - rand(1, 10)))
            ->and($card->setName(uniqid()))
            ->and($card->setNumber($number = '4111111111111111'))
            ->and($card->setZipCode(substr(uniqid(), 0, rand(2, 8))))

            ->if($customer = new Stancer\Customer())
            ->and($customer->setName(uniqid()))
            ->and($customer->setEmail(uniqid() . '@example.org'))
            ->and($customer->setMobile(uniqid()))

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($this->getRandomAmount()))
            ->and($this->testedInstance->setCard($card))
            ->and($this->testedInstance->setCurrency('EUR'))
            ->and($this->testedInstance->setCustomer($customer))
            ->and($this->testedInstance->setDescription(uniqid()))
            ->and($this->testedInstance->setOrderId(uniqid()))

            ->if($logger = new mock\Stancer\Core\Logger())
            ->and($config->setLogger($logger))
            ->and($logMessage = 'Payment of 1.00 eur with mastercard "4444"')

            ->and($location = $this->testedInstance->getUri())
            ->and($cardLocation = $this->testedInstance->getCard()->getUri())
            ->and($customerLocation = $this->testedInstance->getCustomer()->getUri())
            ->then
                ->exception(function () {
                    $this->testedInstance->send();
                })
                    ->isInstanceOf(Stancer\Exceptions\InvalidExpirationException::class)
                        ->message
                            ->isIdenticalTo('Card expiration is invalid.')

            ->if($card->setExpYear($this->getRandomExpYear()))
            ->and(
                $cardOptions = $this->mockRequestOptions(
                    $config,
                    [
                        'body' => json_encode(
                            $this->testedInstance->getCard()
                        ),
                    ]
                )
            )
            ->and($customerOptions = $this->mockRequestOptions(
                $config,
                [
                    'body' => json_encode(
                        $this->testedInstance->getCustomer()->jsonSerialize()
                    ),
                ],
            ))
            ->given($bodyWithCardandCustomer = $this->testedInstance->jsonSerialize())
            ->then
                ->assert('we call the API')
                    ->variable($this->testedInstance->getId())
                        ->isNull

                    ->object($this->testedInstance->send())
                        ->isTestedInstance

                    ->mock($client)
                        ->call('request')
                        ->withArguments('POST', $cardLocation, $cardOptions)
                                ->once

                    ->mock($client)
                        ->call('request')
                        ->withArguments('POST', $customerLocation, $customerOptions)
                            ->once

                    ->and($options = $this->mockRequestOptions(
                        $config,
                        [
                            'body' => json_encode(
                                array_merge(
                                    $bodyWithCardandCustomer,
                                    [
                                        'card' => $this->testedInstance->getCard()->getId(),
                                        'customer' => $this->testedInstance->getCustomer()->getId(),
                                    ]
                                ),
                            ),
                        ],
                    ))
                    ->mock($client)
                        ->call('request')
                        ->withArguments('POST', $location, $options)
                            ->once

                    ->mock($logger)
                        ->call('info')->withArguments($logMessage)->once

                ->assert('we receive the correct payment')
                    // Payment object
                    ->string($this->testedInstance->getId())
                        ->isIdenticalTo('paym_KIVaaHi7G8QAYMQpQOYBrUQE')

                    ->dateTime($this->testedInstance->getCreationDate())
                        ->isEqualTo(new \DateTime('@1538564253'))

                    ->integer($this->testedInstance->getAmount())
                        ->isIdenticalTo(100)

                    ->object($this->testedInstance->getCard())
                        ->isIdenticalTo($card)

                    ->enum($this->testedInstance->getCurrency())
                        ->isIdenticalTo(Stancer\Currency::EUR)

                    ->object($this->testedInstance->getCustomer())
                        ->isIdenticalTo($customer)
                    ->string($this->testedInstance->getUri())
                        ->isIdenticalTo($location . $this->testedInstance->getId())

                    ->string($this->testedInstance->getDescription())
                        ->isIdenticalTo('le test restfull v1')

                    ->variable($this->testedInstance->getOrderId())
                        ->isNull

                ->assert('we receive the correct card')

                    // Card object
                    ->string($card->getBrand())
                        ->isIdenticalTo('mastercard')

                    ->string($card->getCountry())
                        ->isIdenticalTo('US')

                    ->integer($card->getExpMonth())
                        ->isIdenticalTo(2)

                    ->integer($card->getExpYear())
                        ->isIdenticalTo(2020)

                    ->string($card->getId())
                        ->isIdenticalTo('card_xognFbZs935LMKJYeHyCAYUd')

                    ->string($card->getLast4())
                        ->isIdenticalTo('4444')

                    ->variable($card->getName())
                        ->isNull

                    ->string($card->getNumber())
                        ->isIdenticalTo($number) // Number is unchanged in send process

                    ->variable($card->getZipCode())
                        ->isNull
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Payment TransactionTrait
     */
    public function testSend_withoutCardOrSepaV2()
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($config = $this->mockConfig($client, Stancer\Enum\ApiVersion::VERSION_2))

            ->if($response = $this->mockJsonResponse('payment', 'create-no-method'))
            ->if($customerResponse = $this->mockJsonResponse('payment', 'customerStub'))
            ->and($this->calling($client)->request[1] = $customerResponse)
            ->and($this->calling($client)->request[2] = $response)

            ->if($customer = new Stancer\Customer())
            ->and($customer->setName(uniqid()))
            ->and($customer->setEmail(uniqid() . '@example.org'))
            ->and($customer->setMobile(uniqid()))

            ->if($amount = $this->getRandomAmount())
            ->and($currency = $this->cardCurrencyDataProvider(true))

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($amount))
            ->and($this->testedInstance->setCurrency($currency))
            ->and($this->testedInstance->setCustomer($customer))
            ->and($this->testedInstance->setDescription(uniqid()))
            ->and($this->testedInstance->setOrderId(uniqid()))

            ->if($logger = new mock\Stancer\Core\Logger())
            ->and($config->setLogger($logger))
            ->and($logMessage = 'Payment of 100.00 eur without payment method')

            ->and($customerOptions = $this->mockRequestOptions($config, [
                'body' => json_encode($this->testedInstance->getCustomer()),
            ]))
            ->and($objectArray = $this->testedInstance->toArray())

            ->and($location = $this->testedInstance->getUri())
            ->and($customerLocation = $this->testedInstance->getCustomer()->getUri())

            ->then
                ->assert('we send the payment')
                    ->variable($this->testedInstance->getId())
                        ->isNull

                    ->object($this->testedInstance->send())
                        ->isTestedInstance

                    ->mock($client)
                        ->call('request')
                            ->withArguments('POST', $customerLocation, $customerOptions)
                                ->once

                    ->and($options = $this->mockRequestOptions($config, [
                        'body' => json_encode(
                            array_merge(
                                $objectArray,
                                ['customer' => $this->testedInstance->getCustomer()->getId()]
                            )
                        )]))

                    ->mock($client)
                        ->call('request')
                            ->withArguments('POST', $location, $options)
                                ->once

                    ->mock($logger)
                        ->call('info')->withArguments($logMessage)->once

                ->assert('we receive the payment')
                    ->string($this->testedInstance->getId())
                        ->isIdenticalTo('paym_pia9ossoqujuFFbX0HdS3FLi')

                    ->dateTime($this->testedInstance->getCreationDate())
                        ->isEqualTo(new \DateTime('@1562085759'))

                    ->integer($this->testedInstance->getAmount())
                        ->isIdenticalTo(10000)

                    ->enum($this->testedInstance->getCurrency())
                        ->isIdenticalTo(Stancer\Currency::EUR)

                    ->object($this->testedInstance->getCustomer())
                        ->isIdenticalTo($customer)

                    ->string($this->testedInstance->getDescription())
                        ->isIdenticalTo('Test payment without any card or sepa account')

                    ->variable($this->testedInstance->getOrderId())
                        ->isNull

                    ->variable($this->testedInstance->getCard())
                        ->isNull

                    ->variable($this->testedInstance->getSepa())
                        ->isNull

                    ->variable($this->testedInstance->getMethod())
                        ->isNull
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Device Payment TransactionTrait
     */
    public function testSend_deviceV2()
    {
        $this
            ->given($client = new mock\Stancer\Http\Client())
            ->and($config = $this->mockConfig($client, Stancer\Enum\ApiVersion::VERSION_2))

            ->if($response = $this->mockJsonResponse('payment', 'create-card'))
            ->if($cardResponse = $this->mockJsonResponse('payment', 'cardStub'))
            ->if($customerResponse = $this->mockJsonResponse('payment', 'customerStub'))
            ->and($this->calling($client)->request[1] = $cardResponse)
            ->and($this->calling($client)->request[2] = $customerResponse)
            ->and($this->calling($client)->request[3] = $response)

            ->if($port = rand(1, 65535))
            ->and($addr = $this->ipDataProvider(true))
            ->and($url = 'https://www.example.org?' . uniqid())

            ->if($this->function->getenv = false)

            ->if($card = new Stancer\Card())
            ->and($card->setCvc($this->getRandomCvc()))
            ->and($card->setExpMonth($this->getRandomMonth()))
            ->and($card->setExpYear($this->getRandomExpYear()))
            ->and($card->setName(uniqid()))
            ->and($card->setNumber('4111111111111111'))
            ->and($card->setZipCode(substr(uniqid(), 0, rand(2, 8))))

            ->if($customer = new Stancer\Customer())
            ->and($customer->setName(uniqid()))
            ->and($customer->setEmail(uniqid() . '@example.org'))
            ->and($customer->setMobile(uniqid()))

            ->if($this->newTestedInstance)
            ->and($this->testedInstance->setAmount($this->getRandomAmount()))
            ->and($this->testedInstance->setAuth($url))
            ->and($this->testedInstance->setCard($card))
            ->and($this->testedInstance->setCurrency('EUR'))
            ->and($this->testedInstance->setCustomer($customer))
            ->and($this->testedInstance->setDescription(uniqid()))

            ->and(
                $array
                = array_merge(
                    $this->testedInstance->toArray(),
                    [
                        'device' => [
                            'ip' => $addr,
                            'port' => $port,
                        ],
                        'auth' => true,
                    ]
                )
            )

            ->and($options = $this->mockRequestOptions($config, [
                'body' => json_encode($array),
            ]))
            ->and($location = $this->testedInstance->getUri())
            ->then
                ->assert('Must have an IP address in env')
                    ->exception(function () {
                        $this->testedInstance->send();
                    })
                        ->isInstanceOf(Stancer\Exceptions\InvalidIpAddressException::class)

                ->assert('Must have an port in env')
                    ->if($this->function->getenv = function ($varname) use ($addr) {
                        $name = strtolower($varname);

                        if ($name === 'remote_addr') {
                            return $addr;
                        }

                        return null;
                    })
                    ->then
                        ->exception(function () {
                            $this->testedInstance->send();
                        })
                            ->isInstanceOf(Stancer\Exceptions\InvalidPortException::class)

                ->assert('Should add a device')
                    ->if($this->function->getenv = function ($varname) use ($addr, $port) {
                        $name = strtolower($varname);

                        if ($name === 'remote_addr') {
                            return $addr;
                        }

                        if ($name === 'remote_port') {
                            return $port;
                        }

                        return null;
                    })
                    ->then
                        ->variable($this->testedInstance->getId())
                            ->isNull
                        ->object($this->testedInstance->send())
                            ->isTestedInstance
                        ->and($options = $this->mockRequestOptions($config, [
                            'body' => json_encode(
                                array_merge(
                                    $array,
                                    [
                                        'card' => $this->testedInstance->getCard()->getId(),
                                        'customer' => $this->testedInstance->getCustomer()->getId(),
                                    ],
                                ),
                            ),
                        ]))

                        ->string($this->testedInstance->getId())
                            ->isIdenticalTo('paym_KIVaaHi7G8QAYMQpQOYBrUQE')

                        ->mock($client)
                            ->call('request')
                                ->withArguments('POST', $location, $options)
                                    ->once
        ;
    }

    /**
     * @tags AbstractObject AmountTrait AliasTrait Payment Refund TransactionTrait
     */
    public function testRefundV2()
    {
        $version = Stancer\Enum\ApiVersion::VERSION_2;
        $this
            ->given($logger = new mock\Stancer\Core\Logger())

            ->if($paymentData = $this->getFixtureData('payment', 'read'))
            ->and($paid = $paymentData['amount'])

            ->if($amount = $this->getRandomAmount($paid - 50))
            ->and($refund1Data = $this->getFixtureData('refund', 'read'))
            ->and($refund1Data['amount'] = $amount)

            ->if($lastPart = $paid - $amount)
            ->and($refund2Data = $this->getFixtureData('refund', 'read'))
            ->and($refund2Data['amount'] = $lastPart)

            ->given($id = $paymentData['id'])
            ->and($tooMuch = rand($paid + 1, 9999))
            ->and($notEnough = rand(1, 49))
            ->then
                ->assert('Without refunds we get an empty array')
                    ->given($client = new mock\Stancer\Http\Client())
                    ->and($config = $this->mockConfig($client, $version))
                    ->and($config->setLogger($logger))
                    ->and($paymentResponse = $this->mockResponse(json_encode($paymentData)))
                    ->and($emptyRefund = $this->mockResponse(json_encode([])))
                    ->if($this->calling($client)->request[1] = $emptyRefund)
                    ->and($this->calling($client)->request = $paymentResponse)
                    ->and($this->newTestedInstance($id))
                        ->then
                            ->array($this->testedInstance->getRefunds())
                                ->isEmpty

                ->assert('We can not refund more than paid')
                    ->if($this->calling($client)->request[1] = $emptyRefund)
                    ->and($this->calling($client)->request = $paymentResponse)
                    ->and($this->newTestedInstance($id))
                        ->then
                            ->exception(function () use ($tooMuch) {
                                $this->testedInstance->refund($tooMuch);
                            })
                            ->isInstanceOf(Stancer\Exceptions\InvalidAmountException::class)
                                ->message
                                ->isIdenticalTo('You are trying to refund (' . sprintf('%.02f', $tooMuch / 100) . ' EUR) more than paid (34.06 EUR).')

                ->assert('Amount must be greater or equal than 50')
                    ->if($this->calling($client)->request = $this->mockResponse(json_encode($paymentData)))
                    ->and($this->calling($client)->request[1] = $this->mockResponse(json_encode([])))
                    ->and($this->newTestedInstance($id))
                    ->then
                        ->exception(function () use ($notEnough) {
                            $this->testedInstance->refund($notEnough);
                        })
                        ->isInstanceOf(Stancer\Exceptions\InvalidAmountException::class)
                            ->message
                            ->isIdenticalTo('Amount must be greater than or equal to 50.')

                ->assert('We can put a refund amount')
                    ->if($this->calling($client)->request[1] = $emptyRefund)
                    ->and($this->calling($client)->request[2] = $paymentResponse)
                    ->and($this->calling($client)->request[3] = $this->mockResponse(json_encode($refund1Data)))
                    ->and($this->newTestedInstance($id))
                        ->then
                            ->object($this->testedInstance->refund($amount))
                                ->isTestedInstance

                            ->array($refunds = $this->testedInstance->getRefunds())
                                ->object[0]
                                    ->isInstanceOf(Stancer\Refund::class)
                                ->size
                                    ->isEqualTo(1)

                            ->object($refunds[0]->getPayment())
                                ->isTestedInstance

                            ->integer($refunds[0]->getAmount())
                                ->isIdenticalTo($amount)

                            ->boolean($this->testedInstance->isModified())
                                ->isFalse

                            ->boolean($refunds[0]->isModified())
                                ->isFalse

                            ->mock($logger)
                                ->call('info')
                                    ->withArguments(sprintf('Refund of %.02f EUR on payment "%s"', $amount / 100, $id))
                                        ->once

                ->assert('We can not refund more than refundable')

                    ->if($this->calling($client)->request[1] = $emptyRefund)
                    ->and($this->calling($client)->request[2] = $paymentResponse)
                    ->and($this->calling($client)->request[3] = $this->mockResponse(json_encode($refund1Data)))
                    ->and($this->newTestedInstance($id))
                    ->and($this->testedInstance->refund($amount))
                        ->then
                            ->exception(function () use ($paid) {
                                $this->testedInstance->refund($paid);
                            })
                            ->isInstanceOf(Stancer\Exceptions\InvalidAmountException::class)
                                ->message
                                    ->isIdenticalTo('You are trying to refund (' . sprintf('%.02f', $paid / 100) . ' EUR) more than paid (34.06 EUR with ' . sprintf('%.02f', $amount / 100) . ' EUR already refunded).')

                ->assert('Without amount we will refund all')
                    ->if($this->calling($client)->request[1] = $emptyRefund)
                    ->and($this->calling($client)->request[2] = $paymentResponse)
                    ->and($this->calling($client)->request[3] = $this->mockResponse(json_encode($refund1Data)))
                    ->and($this->calling($client)->request[4] = $this->mockResponse(json_encode($refund2Data)))
                    ->if($this->newTestedInstance($id)->refund($amount))
                        ->then
                            ->object($this->testedInstance->refund())
                                ->isTestedInstance

                            ->array($refunds = $this->testedInstance->getRefunds())
                                ->hasSize(2)
                                ->object[0]
                                    ->isInstanceOf(Stancer\Refund::class)
                                ->object[1]
                                    ->isInstanceOf(Stancer\Refund::class)

                            ->object($refunds[0]->getPayment())
                                ->isTestedInstance

                            ->integer($refunds[0]->getAmount())
                                ->isIdenticalTo($amount)

                            ->object($refunds[1]->getPayment())
                                ->isTestedInstance

                            ->integer($refunds[1]->getAmount())
                                ->isIdenticalTo($lastPart)

                            ->boolean($this->testedInstance->isModified())
                                ->isFalse

                            ->boolean($refunds[0]->isModified())
                                ->isFalse

                            ->boolean($refunds[1]->isModified())
                                ->isFalse

                            ->mock($logger)
                                ->call('info')
                                    ->withArguments(sprintf('Refund of %.02f EUR on payment "%s"', $lastPart / 100, $id))
                                        ->once

                ->assert('We can not refund on unsent payment')
                    ->exception(function () {
                        $this->newTestedInstance->refund();
                    })
                    ->isInstanceOf(Stancer\Exceptions\MissingPaymentIdException::class)
                    ->message
                        ->isIdenticalTo('A payment ID is mandatory. Maybe you forgot to send the payment.')

                ->assert('Should work with methods allowed (internal bug)')
                    ->if($this->calling($client)->request[1] = $emptyRefund)
                    ->if($this->calling($client)->request[2] = $this->mockJsonResponses([['payment', 'read-methods-allowed'], ['refund', 'read']]))
                    ->then
                    ->array($this->newTestedInstance($id)->getMethodsAllowed())
                        ->hasSize(2)
                        ->containsValues([Stancer\Payment\MethodsAllowed::CARD, Stancer\Payment\MethodsAllowed::SEPA])

                    ->object($this->testedInstance->refund())
                        ->isTestedInstance
        ;
    }

    public function test_getPaymentIntent()
    {
        Stancer\Config::getGlobal()->setVersion(Stancer\Enum\ApiVersion::VERSION_2);

        $this
            ->given($payment_intent = new Stancer\PaymentIntent())
            ->if($this->newTestedInstance)
            ->then
                ->assert('Null as default')

                    ->variable($this->testedInstance->getPaymentIntent())
                        ->isNull

                ->assert('Should throw an exception if setted')
                        ->exception(function () use ($payment_intent) {
                            $this->testedInstance->setPaymentIntent($payment_intent);
                        })
                        ->isInstanceOf(Stancer\Exceptions\BadMethodCallException::class)
                        ->message
                            ->isIdenticalTo('You are not allowed to modify "paymentIntent".')

                ->assert('Get value')

                    ->if($this->testedInstance->hydrate(['payment_intent' => $payment_intent]))
                    ->then
                        ->object($this->testedInstance->getPaymentIntent())
                            ->isIdenticalTo($payment_intent)
        ;
    }
    //endregion
}
