<?php

#[ORM\Column(length: 180, unique: true)]
private string $email;

#[ORM\Column(type: Types::TEXT, nullable: true)]
private ?string $description = null;

#[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
private string $price;

#[ORM\Column]
private array $settings = [];                       // JSON

#[ORM\Column(enumType: Status::class)]
private Status $status = Status::New;
