<?php

namespace App\Form\Model;

use Symfony\Component\Validator\Constraints as Assert;

final class RegistrationData
{
    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $firstName = '';

    #[Assert\NotBlank]
    #[Assert\Length(max: 100)]
    public string $lastName = '';

    #[Assert\NotBlank]
    #[Assert\Email]
    #[Assert\Length(max: 180)]
    public string $email = '';

    #[Assert\Choice(choices: ['client', 'contractor'])]
    public string $accountType = 'client';

    #[Assert\Length(max: 150)]
    public string $displayName = '';

    #[Assert\Length(max: 100)]
    public string $city = '';

    public string $description = '';
}
