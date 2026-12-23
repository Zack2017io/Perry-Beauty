<?php

/*
 * What customers read in emails and on their order page, with the name shown in the admin. Change the
 * text there, under Messages. {store} becomes the store's name and, in texts about an order, {order}
 * its number. Texts about a customer group can use {group}.
 */
return [
    'order_subject' => ['label' => 'Subject of every order email', 'text' => '{store}: an update on order {order}'],
    'order_placed_email' => ['label' => 'Email: order placed', 'text' => 'Thank you. We have received your order.'],
    'order_shipped_email' => ['label' => 'Email: order shipped', 'text' => 'Your order is on its way.'],
    'order_delivered_email' => ['label' => 'Email: order delivered', 'text' => 'Your order was delivered. Tell us what you think: you can review each item from your order page.'],
    'order_cancelled_email' => ['label' => 'Email: order cancelled, nothing was paid', 'text' => 'Your order was cancelled.'],
    'order_refunded_email' => ['label' => 'Email: order cancelled and refunded', 'text' => 'Your order was cancelled. We have sent your money back, which can take up to 10 days to reach you.'],
    'order_unpaid_page' => ['label' => 'Order page: waiting for payment', 'text' => 'We are waiting for your payment to be confirmed. If you have paid, look here again in a minute.'],
    'order_placed_page' => ['label' => 'Order page: placed', 'text' => 'Thank you. We have received your order.'],
    'order_shipped_page' => ['label' => 'Order page: shipped', 'text' => 'Your order is on its way.'],
    'order_delivered_page' => ['label' => 'Order page: delivered', 'text' => 'Your order was delivered.'],
    'order_cancelled_page' => ['label' => 'Order page: cancelled', 'text' => 'This order was cancelled.'],
    'order_gift_cards' => ['label' => 'Email and order page: only gift cards were ordered', 'text' => 'Thank you for your order. Your gift card comes in a separate email.'],
    'gift_card_subject' => ['label' => 'Subject of the gift card email', 'text' => '{store}: your gift card'],
    'gift_card_email' => ['label' => 'Email: gift card', 'text' => 'Here is your gift card. Type the code in your bag or at checkout to pay with it. Keep it safe: anyone who has the code can use it.'],
    'ambassador_subject' => ['label' => 'Subject of every email to ambassadors', 'text' => '{store}: ambassador program'],
    'ambassador_approved_email' => ['label' => 'Email: ambassador approved', 'text' => 'Welcome! You are now one of our ambassadors. Your link is on your ambassador page.'],
    'ambassador_declined_email' => ['label' => 'Email: ambassador application declined', 'text' => 'Thank you for your interest in our ambassador program. We cannot accept your application at this time.'],
    'ambassador_paid_email' => ['label' => 'Email: ambassador paid', 'text' => 'We have sent you your commission. The details are on your ambassador page.'],
    'group_subject' => ['label' => 'Subject of every email about a customer group', 'text' => '{store}: {group}'],
    'group_approved_email' => ['label' => 'Email: accepted to a customer group', 'text' => 'Welcome to {group}. Sign in to see your prices.'],
    'group_declined_email' => ['label' => 'Email: application to a customer group declined', 'text' => 'Thank you for your application to {group}. We cannot accept it at this time.'],
    'ticket_received_email' => ['label' => 'Email: help request received', 'text' => 'We have received your message and will answer as soon as we can.'],
    'ticket_answered_email' => ['label' => 'Email: help request answered', 'text' => 'We have answered your help request.'],
];
