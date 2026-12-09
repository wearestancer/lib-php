<?php

declare(strict_types=1);

namespace Stancer;

use Stancer;

/**
 * Representation of a dispute.
 *
 * @method integer getAmount() Get the disputed amount.
 * @method ?\DateTimeImmutable getCreated() Get creation date.
 * @method string getCurrency() Get the currency of the disputed amount.
 * @method ?integer getFee() Get the fee associated to this dispute.
 * @method ?string getOrderId() Get the order_id you specified in your inital payment request.
 * @method \Stancer\Payment getPayment() Get the related payment's identifier.
 * @method ?\Stancer\PaymentIntent getPaymentIntent() Get the related payment intent's identifier.
 * @method ?\Stancer\Payout getPayout() Get the related payout's identifier.
 * @method string getResponse() Get the response code.
 * @method ?\Stancer\Dispute\Status getStatus() Get the status of the dispute.
 * @method ?string getType() Get the detailed type of the dispute.
 * @method integer get_amount() Get the disputed amount.
 * @method ?\DateTimeImmutable get_created() Get creation date.
 * @method ?\DateTimeImmutable get_created_at() Get creation date.
 * @method ?\DateTimeImmutable get_creation_date() Get creation date.
 * @method string get_currency() Get the currency of the disputed amount.
 * @method string get_endpoint() Get API endpoint.
 * @method string get_entity_name() Get entity name.
 * @method ?integer get_fee() Get the fee associated to this dispute.
 * @method ?string get_id() Get object ID.
 * @method ?string get_order_id() Get the order_id you specified in your inital payment request.
 * @method \Stancer\Payment get_payment() Get the related payment's identifier.
 * @method ?\Stancer\PaymentIntent get_payment_intent() Get the related payment intent's identifier.
 * @method ?\Stancer\Payout get_payout() Get the related payout's identifier.
 * @method string get_response() Get the response code.
 * @method ?\Stancer\Dispute\Status get_status() Get the status of the dispute.
 * @method ?string get_type() Get the detailed type of the dispute.
 * @method string get_uri() Get entity resource location.
 *
 * @property-read integer $amount The disputed amount.
 * @property-read ?\DateTimeImmutable $created Creation date.
 * @property-read ?\DateTimeImmutable $createdAt Creation date.
 * @property-read ?\DateTimeImmutable $created_at Creation date.
 * @property-read ?\DateTimeImmutable $creationDate Creation date.
 * @property-read ?\DateTimeImmutable $creation_date Creation date.
 * @property-read string $currency The currency of the disputed amount.
 * @property-read string $endpoint API endpoint.
 * @property-read string $entityName Entity name.
 * @property-read string $entity_name Entity name.
 * @property-read ?integer $fee The fee associated to this dispute.
 * @property-read ?string $id Object ID.
 * @property-read ?string $orderId The order_id you specified in your inital payment request.
 * @property-read ?string $order_id The order_id you specified in your inital payment request.
 * @property-read \Stancer\Payment $payment The related payment's identifier.
 * @property-read ?\Stancer\PaymentIntent $paymentIntent The related payment intent's identifier.
 * @property-read ?\Stancer\PaymentIntent $payment_intent The related payment intent's identifier.
 * @property-read ?\Stancer\Payout $payout The related payout's identifier.
 * @property-read string $response The response code.
 * @property-read ?\Stancer\Dispute\Status $status The status of the dispute.
 * @property-read ?string $type The detailed type of the dispute.
 * @property-read string $uri Entity resource location.
 */
class Dispute extends Stancer\Core\AbstractObject
{
    use Stancer\Traits\SearchTrait;

    #[Stancer\WillChange\PHP8_3\TypedClassConstants]
    final public const ENDPOINT = 'disputes';

    /**
     * @phpstan-var array<string, DataModel>
     */
    protected array $dataModel = [
        'amount' => [
            'desc' => 'The disputed amount',
            'nullable' => false,
            'restricted' => true,
            'type' => self::INTEGER,
        ],
        'currency' => [
            'desc' => 'The currency of the disputed amount',
            'coerce' => Stancer\Core\Type\Helper::TO_LOWER,
            'nullable' => false,
            'restricted' => true,
            'type' => self::STRING,
        ],
        'fee' => [
            'desc' => 'The fee associated to this dispute',
            'restricted' => true,
            'type' => self::INTEGER,
        ],
        'orderId' => [
            'desc' => 'The order_id you specified in your inital payment request',
            'restricted' => true,
            'size' => [
                'min' => 1,
                'max' => 36,
            ],
            'type' => self::STRING,
        ],
        'payment' => [
            'desc' => 'The related payment\'s identifier',
            'nullable' => false,
            'restricted' => true,
            'type' => Stancer\Payment::class,
        ],
        'paymentIntent' => [
            'desc' => 'The related payment intent\'s identifier',
            'restricted' => true,
            'type' => Stancer\PaymentIntent::class,
        ],
        'payout' => [
            'desc' => 'The related payout\'s identifier',
            'restricted' => true,
            'type' => Stancer\Payout::class,
        ],
        'response' => [
            'desc' => 'The response code',
            'nullable' => false,
            'restricted' => true,
            'type' => self::STRING,
        ],
        'status' => [
            'desc' => 'The status of the dispute',
            'restricted' => true,
            'type' => Stancer\Dispute\Status::class,
        ],
        'type' => [
            'desc' => 'The detailed type of the dispute',
            'restricted' => true,
            'type' => self::STRING,
        ],
    ];
}
