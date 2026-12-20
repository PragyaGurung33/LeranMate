
<?php

require_once 'includes/config.php';

// Set page title.
$pageTitle = 'Learn together';

// Include header.
require 'includes/header.php';

?>

<style>

/* ==========================================
   LEARNMATE MODERN HOMEPAGE
========================================== */

:root {
    --lm-primary: #46538d;
    --lm-secondary: #7184d8;
    --lm-purple: #8b75e8;
    --lm-dark: #22243a;
    --lm-text: #62677c;
    --lm-light: #f5f6fc;
    --lm-white: #ffffff;
    --lm-border: #e9eaf3;
}

.lm-hero *,
.lm-section *,
.lm-benefits-section *,
.lm-cta-section * {
    box-sizing: border-box;
}

.lm-hero a,
.lm-section a,
.lm-benefits-section a,
.lm-cta-section a {
    text-decoration: none;
}


/* ==========================================
   HERO SECTION
========================================== */

.lm-hero {
    position: relative;
    overflow: hidden;
    padding: 90px 7% 105px;
    background:
        radial-gradient(circle at 85% 20%,
        rgba(139,117,232,.15), transparent 32%),
        linear-gradient(135deg,#f8f9ff,#f0f2ff,#fff);
}

.lm-hero-bg {
    position: absolute;
    width: 450px;
    height: 450px;
    right: -180px;
    bottom: -200px;
    border-radius: 50%;
    background: rgba(113,132,216,.08);
    filter: blur(5px);
}

.lm-hero-container {
    max-width: 1250px;
    margin: auto;
    display: grid;
    grid-template-columns: 1.05fr .95fr;
    align-items: center;
    gap: 65px;
    position: relative;
    z-index: 1;
}

.lm-label {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 11px 17px;
    background: #eceeff;
    color: var(--lm-primary);
    border-radius: 30px;
    font-size: 12px;
    font-weight: 750;
    letter-spacing: 1px;
    margin-bottom: 25px;
}

.lm-label-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #7d75e9;
    box-shadow: 0 0 0 4px rgba(125,117,233,.12);
}

.lm-hero-content h1 {
    font-size: clamp(39px,5vw,64px);
    line-height: 1.15;
    color: var(--lm-dark);
    font-weight: 800;
    letter-spacing: -2px;
    margin: 0 0 23px;
}

.lm-hero-content h1 span {
    display: block;
    background: linear-gradient(100deg,#46538d,#8b75e8);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
}

.lm-hero-description {
    color: var(--lm-text);
    font-size: 16px;
    line-height: 1.9;
    max-width: 560px;
    margin-bottom: 30px;
}


/* Hero Buttons */

.lm-hero-buttons,
.lm-cta-buttons {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
}

.lm-btn {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    gap: 12px;
    padding: 15px 23px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 700;
    transition: .3s ease;
    cursor: pointer;
}

.lm-btn-primary {
    color: white !important;
    background: linear-gradient(120deg,#46538d,#6e75c8);
    box-shadow: 0 9px 22px rgba(70,83,141,.22);
}

.lm-btn-primary:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 28px rgba(70,83,141,.3);
}

.lm-btn-outline {
    background: white;
    color: var(--lm-primary) !important;
    border: 1px solid #dfe2f3;
}

.lm-btn-outline:hover {
    background: #f0f1ff;
    transform: translateY(-4px);
}

.lm-btn span {
    font-size: 19px;
    transition: transform .3s ease;
}

.lm-btn:hover span {
    transform: translateX(5px);
}


/* Hero Benefits */

.lm-hero-benefits {
    display: flex;
    flex-wrap: wrap;
    gap: 18px;
    margin-top: 35px;
}

.lm-hero-benefits div {
    display: flex;
    align-items: center;
    gap: 7px;
    font-size: 12px;
    font-weight: 600;
    color: #60667c;
}

.lm-check {
    display: inline-flex;
    justify-content: center;
    align-items: center;
    width: 19px;
    height: 19px;
    border-radius: 50%;
    color: #fff;
    background: #6d79bd;
    font-size: 11px;
}


/* ==========================================
   HERO DASHBOARD
========================================== */

.lm-hero-visual {
    position: relative;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 470px;
}

.lm-visual-glow {
    position: absolute;
    width: 380px;
    height: 380px;
    border-radius: 50%;
    background: linear-gradient(
        135deg,
        rgba(113,132,216,.2),
        rgba(139,117,232,.15)
    );
    filter: blur(30px);
}

.lm-dashboard-card {
    position: relative;
    z-index: 2;
    width: 100%;
    max-width: 440px;
    padding: 28px;
    background: rgba(255,255,255,.96);
    border: 1px solid rgba(255,255,255,.9);
    border-radius: 23px;
    box-shadow: 0 25px 70px rgba(48,56,105,.15);
    animation: lm-float 5s ease-in-out infinite;
}

.lm-dashboard-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 25px;
}

.lm-small-heading {
    color: #8b8fa4;
    font-size: 10px;
    font-weight: 750;
    letter-spacing: 1.3px;
}

.lm-dashboard-top h3 {
    font-size: 20px;
    color: var(--lm-dark);
    margin: 8px 0 0;
}

.lm-dashboard-icon {
    width: 43px;
    height: 43px;
    display: grid;
    place-items: center;
    border-radius: 13px;
    background: #eeeaff;
    color: #7966d9;
    font-size: 23px;
}

.lm-search-preview {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 15px;
    border: 1px solid #e8e9f3;
    background: #fafaff;
    border-radius: 12px;
}

.lm-search-preview > span {
    font-size: 27px;
    color: #6d72c3;
}

.lm-search-preview div {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

.lm-search-preview strong {
    color: #393d57;
    font-size: 12px;
}

.lm-search-preview small {
    color: #9599aa;
    font-size: 11px;
}

.lm-subject-heading {
    margin: 24px 0 13px;
    color: #454962;
    font-size: 13px;
    font-weight: 750;
}

.lm-subject-list {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
}

.lm-subject {
    border: 1px solid #e8e9f3;
    background: #fff;
    color: #60647c;
    padding: 9px 12px;
    border-radius: 9px;
    font-size: 11px;
    font-weight: 650;
    cursor: pointer;
    transition: .25s ease;
}

.lm-subject span {
    margin-right: 4px;
}

.lm-subject:hover,
.lm-subject.active {
    background: #efedff;
    border-color: #a69ae9;
    color: #6355b7;
    transform: translateY(-2px);
}

.lm-match-preview {
    display: flex;
    align-items: center;
    gap: 12px;
    background: linear-gradient(120deg,#f2f0ff,#f7f7ff);
    padding: 16px;
    margin-top: 23px;
    border-radius: 13px;
    transition: .3s ease;
}

.lm-match-icon {
    flex-shrink: 0;
    width: 40px;
    height: 40px;
    display: grid;
    place-items: center;
    border-radius: 12px;
    background: #7869d7;
    color: white;
    font-size: 20px;
}

.lm-match-text {
    flex: 1;
    min-width: 0;
}

.lm-match-text small {
    color: #8275c5;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: .8px;
}

.lm-match-text strong {
    display: block;
    color: #343653;
    font-size: 15px;
    margin: 5px 0;
}

.lm-match-text p {
    color: #797d91;
    font-size: 11px;
    line-height: 1.6;
    margin: 0;
}

.lm-match-arrow {
    color: #7967d7;
    font-size: 21px;
}

.lm-dashboard-link {
    display: block;
    text-align: center;
    padding-top: 19px;
    color: #5d5fb2 !important;
    font-size: 12px;
    font-weight: 750;
}


/* Floating Cards */

.lm-floating-card {
    position: absolute;
    z-index: 3;
    display: flex;
    align-items: center;
    gap: 11px;
    padding: 13px 16px;
    background: white;
    border: 1px solid #f0f0f6;
    border-radius: 13px;
    box-shadow: 0 12px 35px rgba(48,56,105,.13);
    animation: lm-float 4s ease-in-out infinite;
}

.lm-floating-card-one {
    top: 35px;
    right: -15px;
}

.lm-floating-card-two {
    bottom: 35px;
    left: -25px;
    animation-delay: 1s;
}

.lm-floating-card strong,
.lm-floating-card small {
    display: block;
}

.lm-floating-card strong {
    color: #353952;
    font-size: 12px;
    margin-bottom: 5px;
}

.lm-floating-card small {
    color: #8b8fa1;
    font-size: 10px;
}

.lm-floating-icon {
    display: grid;
    place-items: center;
    width: 37px;
    height: 37px;
    border-radius: 10px;
    font-size: 18px;
}

.lm-floating-icon.purple {
    background: #efebff;
    color: #8069d9;
}

.lm-floating-icon.green {
    background: #e6f8ef;
    color: #36a875;
}


/* ==========================================
   COMMON SECTIONS
========================================== */

.lm-section {
    padding: 95px 7%;
}

.lm-section-heading {
    max-width: 700px;
    margin: 0 auto 55px;
    text-align: center;
}

.lm-section-label {
    color: #7770c6;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.7px;
}

.lm-section-heading h2 {
    color: var(--lm-dark);
    font-size: clamp(29px,4vw,43px);
    line-height: 1.25;
    letter-spacing: -1px;
    margin: 15px 0;
}

.lm-section-heading h2 span {
    color: #7770d5;
}

.lm-section-heading p {
    color: var(--lm-text);
    font-size: 14px;
    line-height: 1.8;
    margin: 0;
}


/* ==========================================
   FEATURES SECTION
========================================== */

.lm-features-section {
    background: white;
}

.lm-feature-grid {
    max-width: 1250px;
    margin: auto;
    display: grid;
    grid-template-columns: repeat(4,1fr);
    gap: 22px;
}

.lm-feature-card {
    padding: 30px 24px;
    background: #fff;
    border: 1px solid #ebecf4;
    border-radius: 17px;
    transition: .3s ease;
}

.lm-feature-card:hover {
    transform: translateY(-9px);
    border-color: #d6d2f8;
    box-shadow: 0 18px 40px rgba(52,57,105,.09);
}

.lm-feature-icon {
    width: 54px;
    height: 54px;
    display: grid;
    place-items: center;
    border-radius: 15px;
    font-size: 27px;
    margin-bottom: 25px;
}

.icon-purple {
    background: #f0ecff;
    color: #846ce0;
}

.icon-blue {
    background: #eaf2ff;
    color: #5485d4;
}

.icon-pink {
    background: #ffedf5;
    color: #df6c9e;
}

.icon-green {
    background: #e7f8ef;
    color: #48a77b;
}

.lm-feature-card h3 {
    color: #292c43;
    font-size: 17px;
    margin: 0 0 13px;
}

.lm-feature-card p {
    color: #777c90;
    font-size: 13px;
    line-height: 1.8;
    min-height: 90px;
    margin: 0 0 18px;
}

.lm-feature-card a {
    color: #6666bd;
    font-size: 12px;
    font-weight: 750;
}


/* ==========================================
   HOW IT WORKS
========================================== */

.lm-process-section {
    background: #f7f8fd;
}

.lm-process-grid {
    max-width: 1120px;
    margin: auto;
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: 25px;
}

.lm-process-card {
    position: relative;
    padding: 30px;
    border: 1px solid #e9eaf3;
    border-radius: 18px;
    background: white;
    transition: .3s ease;
}

.lm-process-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 18px 35px rgba(48,56,105,.09);
}

.lm-step-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 27px;
}

.lm-step-number {
    color: #9b98c8;
    font-size: 15px;
    font-weight: 800;
    letter-spacing: 2px;
}

.lm-step-icon {
    display: grid;
    place-items: center;
    width: 58px;
    height: 58px;
    background: #f0efff;
    border-radius: 16px;
    font-size: 27px;
}

.lm-process-card h3 {
    color: #2b2e45;
    font-size: 21px;
    margin: 0 0 12px;
}

.lm-process-card p {
    color: #777c90;
    font-size: 13px;
    line-height: 1.9;
    min-height: 75px;
    margin: 0 0 20px;
}

.lm-step-bottom {
    padding-top: 16px;
    border-top: 1px solid #eff0f5;
    color: #7770c6;
    font-size: 12px;
    font-weight: 750;
}


/* ==========================================
   BENEFITS SECTION
========================================== */

.lm-benefits-section {
    padding: 95px 7%;
    overflow: hidden;
    background: linear-gradient(120deg,#414f89,#5c65ad,#796bd0);
}

.lm-benefits-container {
    max-width: 1200px;
    margin: auto;
    display: grid;
    grid-template-columns: 1fr 1fr;
    align-items: center;
    gap: 60px;
}

.lm-benefits-content .lm-section-label {
    color: #d3d2ff;
}

.lm-benefits-content h2 {
    color: white;
    font-size: clamp(33px,4vw,48px);
    line-height: 1.25;
    letter-spacing: -1px;
    margin: 18px 0;
}

.lm-benefits-content h2 span {
    color: #d3c7ff;
}

.lm-benefits-content > p {
    color: rgba(255,255,255,.8);
    font-size: 14px;
    line-height: 1.9;
    max-width: 540px;
}

.lm-benefit-list {
    display: grid;
    gap: 16px;
    margin: 28px 0 32px;
}

.lm-benefit-list div {
    display: flex;
    align-items: center;
    gap: 12px;
    color: white;
    font-size: 13px;
}

.lm-benefit-list span {
    width: 23px;
    height: 23px;
    display: grid;
    place-items: center;
    border-radius: 50%;
    background: rgba(255,255,255,.2);
    font-size: 12px;
}

.lm-btn-light {
    background: white;
    color: #505a9c !important;
}

.lm-btn-light:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 25px rgba(0,0,0,.15);
}


/* Benefits Illustration */

.lm-benefits-visual {
    min-height: 400px;
    position: relative;
    display: grid;
    place-items: center;
}

.lm-orbit {
    position: absolute;
    border: 1px solid rgba(255,255,255,.2);
    border-radius: 50%;
}

.orbit-one {
    width: 300px;
    height: 300px;
}

.orbit-two {
    width: 410px;
    height: 410px;
}

.lm-center-circle {
    position: relative;
    z-index: 2;
    width: 150px;
    height: 150px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    border-radius: 50%;
    background: rgba(255,255,255,.16);
    border: 1px solid rgba(255,255,255,.5);
    box-shadow: 0 15px 45px rgba(0,0,0,.12);
    backdrop-filter: blur(10px);
}

.lm-center-circle span {
    color: white;
    font-size: 43px;
    font-weight: 800;
}

.lm-center-circle small {
    color: white;
    font-size: 9px;
    letter-spacing: 2px;
}

.lm-orbit-item {
    position: absolute;
    z-index: 3;
    display: grid;
    place-items: center;
    width: 65px;
    height: 65px;
    background: white;
    border-radius: 18px;
    box-shadow: 0 10px 30px rgba(0,0,0,.15);
    font-size: 29px;
    animation: lm-float 4s ease-in-out infinite;
}

.orbit-item-one {
    top: 35px;
    left: 23%;
}

.orbit-item-two {
    top: 28%;
    right: 8%;
    animation-delay: 1s;
}

.orbit-item-three {
    bottom: 30px;
    right: 22%;
    animation-delay: 2s;
}

.orbit-item-four {
    bottom: 28%;
    left: 8%;
    animation-delay: 1.5s;
}


/* ==========================================
   FAQ SECTION
========================================== */

.lm-faq-section {
    background: white;
}

.lm-faq-container {
    max-width: 800px;
    margin: auto;
}

.lm-faq-item {
    margin-bottom: 14px;
    border: 1px solid #e9eaf3;
    border-radius: 12px;
    overflow: hidden;
    transition: .3s ease;
}

.lm-faq-item:hover,
.lm-faq-item.open {
    border-color: #c9c5f2;
    box-shadow: 0 7px 22px rgba(48,56,105,.06);
}

.lm-faq-question {
    width: 100%;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    padding: 20px 23px;
    background: white;
    border: none;
    text-align: left;
    color: #343750;
    font-family: inherit;
    font-size: 14px;
    font-weight: 750;
    cursor: pointer;
}

.lm-faq-toggle {
    flex-shrink: 0;
    width: 29px;
    height: 29px;
    display: grid;
    place-items: center;
    background: #efedff;
    color: #7568d0;
    border-radius: 50%;
    font-size: 20px;
    transition: .3s ease;
}

.lm-faq-item.open .lm-faq-toggle {
    transform: rotate(45deg);
    background: #7468d0;
    color: white;
}

.lm-faq-answer {
    display: grid;
    grid-template-rows: 0fr;
    transition: grid-template-rows .3s ease;
}

.lm-faq-answer p {
    overflow: hidden;
    color: #777c90;
    font-size: 13px;
    line-height: 1.9;
    margin: 0;
    padding: 0 23px;
}

.lm-faq-item.open .lm-faq-answer {
    grid-template-rows: 1fr;
}

.lm-faq-item.open .lm-faq-answer p {
    padding-bottom: 21px;
}


/* ==========================================
   FINAL CTA SECTION
========================================== */

.lm-cta-section {
    position: relative;
    overflow: hidden;
    padding: 85px 7%;
    background: linear-gradient(125deg,#f0efff,#f8f8ff,#eeefff);
}

.lm-cta-content {
    max-width: 760px;
    margin: auto;
    text-align: center;
    position: relative;
    z-index: 2;
}

.lm-cta-label {
    display: inline-block;
    color: #7770c6;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.8px;
}

.lm-cta-content h2 {
    color: #292d49;
    font-size: clamp(35px,5vw,52px);
    line-height: 1.2;
    margin: 18px 0;
}

.lm-cta-content h2 span {
    color: #7770d5;
}

.lm-cta-content > p {
    color: #777c90;
    font-size: 14px;
    line-height: 1.9;
    max-width: 580px;
    margin: 0 auto 28px;
}

.lm-cta-buttons {
    justify-content: center;
}

.lm-btn-cta {
    color: white !important;
    background: linear-gradient(120deg,#46538d,#8371d8);
    box-shadow: 0 10px 25px rgba(70,83,141,.2);
}

.lm-btn-cta:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 30px rgba(70,83,141,.3);
}

.lm-cta-link {
    color: #555d9c !important;
    font-size: 13px;
    font-weight: 750;
    padding: 12px;
}


/* ==========================================
   ANIMATIONS
========================================== */

@keyframes lm-float {

    0%, 100% {
        transform: translateY(0);
    }

    50% {
        transform: translateY(-10px);
    }

}

.reveal {
    opacity: 0;
    transform: translateY(25px);
    transition: opacity .7s ease, transform .7s ease;
}

.reveal.visible {
    opacity: 1;
    transform: translateY(0);
}


/* ==========================================
   TABLET RESPONSIVE
========================================== */

@media (max-width: 1050px) {

    .lm-hero {
        padding: 75px 5%;
    }

    .lm-hero-container {
        gap: 30px;
    }

    .lm-hero-content h1 {
        font-size: 47px;
    }

    .lm-feature-grid {
        grid-template-columns: repeat(2,1fr);
    }

    .lm-floating-card-one {
        right: -5px;
    }

    .lm-floating-card-two {
        left: -5px;
    }

}


/* ==========================================
   MOBILE RESPONSIVE
========================================== */

@media (max-width: 768px) {

    .lm-hero {
        padding: 65px 6% 75px;
    }

    .lm-hero-container {
        grid-template-columns: 1fr;
        gap: 45px;
    }

    .lm-hero-content {
        text-align: center;
    }

    .lm-hero-content h1 {
        font-size: 43px;
        letter-spacing: -1.5px;
    }

    .lm-hero-description {
        margin-left: auto;
        margin-right: auto;
        font-size: 14px;
    }

    .lm-hero-buttons {
        justify-content: center;
    }

    .lm-hero-benefits {
        justify-content: center;
        gap: 13px;
    }

    .lm-hero-visual {
        min-height: 440px;
        margin: auto;
        width: 100%;
        max-width: 500px;
    }

    .lm-floating-card-one {
        right: -2px;
        top: 10px;
    }

    .lm-floating-card-two {
        left: -2px;
        bottom: 10px;
    }

    .lm-section {
        padding: 70px 6%;
    }

    .lm-section-heading {
        margin-bottom: 38px;
    }

    .lm-feature-grid {
        grid-template-columns: repeat(2,1fr);
        gap: 15px;
    }

    .lm-feature-card {
        padding: 22px 17px;
    }

    .lm-feature-card p {
        min-height: 115px;
    }

    .lm-process-grid {
        grid-template-columns: 1fr;
        max-width: 500px;
    }

    .lm-process-card p {
        min-height: auto;
    }

    .lm-benefits-section {
        padding: 70px 6%;
    }

    .lm-benefits-container {
        grid-template-columns: 1fr;
        gap: 30px;
    }

    .lm-benefits-content {
        text-align: center;
    }

    .lm-benefits-content > p {
        margin-left: auto;
        margin-right: auto;
    }

    .lm-benefit-list {
        max-width: 370px;
        margin-left: auto;
        margin-right: auto;
        text-align: left;
    }

    .lm-benefits-visual {
        min-height: 370px;
    }

    .lm-cta-section {
        padding: 70px 6%;
    }

}


/* ==========================================
   SMALL MOBILE
========================================== */

@media (max-width: 480px) {

    .lm-hero-content h1 {
        font-size: 36px;
    }

    .lm-hero-benefits {
        flex-direction: column;
        align-items: flex-start;
        width: fit-content;
        margin-left: auto;
        margin-right: auto;
    }

    .lm-dashboard-card {
        padding: 20px 16px;
        border-radius: 17px;
    }

    .lm-dashboard-top h3 {
        font-size: 16px;
    }

    .lm-floating-card {
        padding: 10px;
        gap: 7px;
    }

    .lm-floating-card strong {
        font-size: 10px;
    }

    .lm-floating-card small {
        font-size: 9px;
    }

    .lm-floating-icon {
        width: 31px;
        height: 31px;
    }

    .lm-feature-grid {
        grid-template-columns: 1fr;
    }

    .lm-feature-card p {
        min-height: auto;
    }

    .lm-hero-visual {
        min-height: 405px;
    }

    .lm-benefits-visual {
        min-height: 310px;
    }

    .orbit-one {
        width: 230px;
        height: 230px;
    }

    .orbit-two {
        width: 300px;
        height: 300px;
    }

    .lm-orbit-item {
        width: 49px;
        height: 49px;
        font-size: 23px;
    }

    .lm-center-circle {
        width: 115px;
        height: 115px;
    }

    .lm-center-circle span {
        font-size: 34px;
    }

    .lm-cta-content h2 {
        font-size: 36px;
    }

    .lm-faq-question {
        padding: 17px;
        font-size: 12px;
    }

}


/* Accessibility */

@media (prefers-reduced-motion: reduce) {

    .lm-hero *,
    .lm-section *,
    .lm-benefits-section *,
    .lm-cta-section * {
        animation: none !important;
        transition: none !important;
    }

    .reveal {
        opacity: 1;
        transform: none;
    }

}

</style>


<!-- ==========================================
     HERO SECTION
========================================== -->

<section class="lm-hero">

    <div class="lm-hero-bg"></div>

    <div class="lm-hero-container">

        <!-- Hero Content -->

        <div class="lm-hero-content reveal">

            <div class="lm-label">
                <span class="lm-label-dot"></span>
                PEER LEARNING, MADE EASIER
            </div>

            <h1>
                Your learning journey
                <span>starts with a connection.</span>
            </h1>

            <p class="lm-hero-description">
                Learning becomes easier when you learn together.
                Connect with talented students, discover helpful tutors,
                and achieve your academic goals with LearnMate.
            </p>

            <div class="lm-hero-buttons">

                <a href="tutors.php" class="lm-btn lm-btn-primary">
                    Find a peer tutor <span>→</span>
                </a>

                <a href="register.php" class="lm-btn lm-btn-outline">
                    Join LearnMate
                </a>

            </div>

            <div class="lm-hero-benefits">

                <div>
                    <span class="lm-check">✓</span>
                    Learn from peers
                </div>

                <div>
                    <span class="lm-check">✓</span>
                    Find relevant tutors
                </div>

                <div>
                    <span class="lm-check">✓</span>
                    Track your sessions
                </div>

            </div>

        </div>


        <!-- Hero Dashboard -->

        <div class="lm-hero-visual reveal">

            <div class="lm-visual-glow"></div>

            <div class="lm-dashboard-card">

                <div class="lm-dashboard-top">

                    <div>
                        <span class="lm-small-heading">
                            YOUR LEARNING SPACE
                        </span>

                        <h3>Let's learn something new!</h3>
                    </div>

                    <div class="lm-dashboard-icon">
                        ✦
                    </div>

                </div>


                <div class="lm-search-preview">

                    <span>⌕</span>

                    <div>
                        <strong>What do you want to learn?</strong>
                        <small>Explore subjects and topics</small>
                    </div>

                </div>


                <div class="lm-subject-heading">
                    Explore popular subjects
                </div>

                <div class="lm-subject-list">

                    <button class="lm-subject active"
                            data-subject="Java"
                            type="button">
                        <span>☕</span> Java
                    </button>

                    <button class="lm-subject"
                            data-subject="Python"
                            type="button">
                        <span>🐍</span> Python
                    </button>

                    <button class="lm-subject"
                            data-subject="Database"
                            type="button">
                        <span>🗄️</span> Database
                    </button>

                    <button class="lm-subject"
                            data-subject="Networking"
                            type="button">
                        <span>🌐</span> Networking
                    </button>

                </div>


                <div class="lm-match-preview">

                    <div class="lm-match-icon">
                        ✦
                    </div>

                    <div class="lm-match-text">

                        <small>YOUR LEARNING INTEREST</small>

                        <strong id="lmSelectedSubject">
                            Java
                        </strong>

                        <p id="lmSubjectDescription">
                            Explore Java topics and find a peer
                            who can help you understand them.
                        </p>

                    </div>

                    <span class="lm-match-arrow">↗</span>

                </div>


                <a href="tutors.php" class="lm-dashboard-link">
                    Explore tutors →
                </a>

            </div>


            <div class="lm-floating-card lm-floating-card-one">

                <div class="lm-floating-icon purple">
                    ✦
                </div>

                <div>
                    <strong>Learn together</strong>
                    <small>Grow through collaboration</small>
                </div>

            </div>


            <div class="lm-floating-card lm-floating-card-two">

                <div class="lm-floating-icon green">
                    ✓
                </div>

                <div>
                    <strong>Session tracking</strong>
                    <small>Stay organized</small>
                </div>

            </div>

        </div>

    </div>

</section>


<!-- ==========================================
     FEATURES SECTION
========================================== -->

<section class="lm-section lm-features-section" id="features">

    <div class="lm-section-heading reveal">

        <span class="lm-section-label">
            WHY CHOOSE LEARNMATE?
        </span>

        <h2>
            Everything you need to
            <span>learn better.</span>
        </h2>

        <p>
            A simple and supportive learning environment
            designed to make peer tutoring easier.
        </p>

    </div>


    <div class="lm-feature-grid">

        <div class="lm-feature-card reveal">

            <div class="lm-feature-icon icon-purple">
                ⌕
            </div>

            <h3>Find Relevant Tutors</h3>

            <p>
                Discover students who have knowledge
                and skills in the subjects you want to learn.
            </p>

            <a href="tutors.php">
                Explore tutors →
            </a>

        </div>


        <div class="lm-feature-card reveal">

            <div class="lm-feature-icon icon-blue">
                ♧
            </div>

            <h3>Peer Learning Community</h3>

            <p>
                Connect with fellow students, share knowledge,
                and improve your understanding together.
            </p>

            <a href="register.php">
                Join community →
            </a>

        </div>


        <div class="lm-feature-card reveal">

            <div class="lm-feature-icon icon-pink">
                ▣
            </div>

            <h3>Session Management</h3>

            <p>
                Send tutoring requests and keep track
                of your learning session progress.
            </p>

            <a href="register.php">
                Get started →
            </a>

        </div>


        <div class="lm-feature-card reveal">

            <div class="lm-feature-icon icon-green">
                ☆
            </div>

            <h3>Feedback and Reviews</h3>

            <p>
                Share your experience and provide feedback
                after completing a tutoring session.
            </p>

            <a href="register.php">
                Start learning →
            </a>

        </div>

    </div>

</section>


<!-- ==========================================
     HOW IT WORKS
========================================== -->

<section class="lm-section lm-process-section" id="how-it-works">

    <div class="lm-section-heading reveal">

        <span class="lm-section-label">
            HOW LEARNMATE WORKS
        </span>

        <h2>
            Three steps to
            <span>better learning.</span>
        </h2>

        <p>
            Getting academic help should be simple.
            Start your learning journey in three easy steps.
        </p>

    </div>


    <div class="lm-process-grid">

        <div class="lm-process-card reveal">

            <div class="lm-step-top">

                <span class="lm-step-number">01</span>

                <div class="lm-step-icon">🔎</div>

            </div>

            <h3>Discover</h3>

            <p>
                Search for a subject or topic and
                explore students who can help you.
            </p>

            <div class="lm-step-bottom">
                Find your learning partner
            </div>

        </div>


        <div class="lm-process-card reveal">

            <div class="lm-step-top">

                <span class="lm-step-number">02</span>

                <div class="lm-step-icon">🤝</div>

            </div>

            <h3>Connect</h3>

            <p>
                Check tutor profiles and send a
                tutoring request based on your needs.
            </p>

            <div class="lm-step-bottom">
                Connect with a peer
            </div>

        </div>


        <div class="lm-process-card reveal">

            <div class="lm-step-top">

                <span class="lm-step-number">03</span>

                <div class="lm-step-icon">🎓</div>

            </div>

            <h3>Grow</h3>

            <p>
                Participate in learning sessions,
                track progress, and share feedback.
            </p>

            <div class="lm-step-bottom">
                Improve together
            </div>

        </div>

    </div>

</section>


<!-- ==========================================
     BENEFITS SECTION
========================================== -->

<section class="lm-benefits-section">

    <div class="lm-benefits-container">

        <div class="lm-benefits-content reveal">

            <span class="lm-section-label">
                LEARNING IS BETTER TOGETHER
            </span>

            <h2>
                Share knowledge.
                <span>Build confidence.</span>
                Grow together.
            </h2>

            <p>
                You don't have to figure everything out alone.
                LearnMate helps students connect with peers,
                exchange knowledge, and make learning more
                collaborative.
            </p>

            <div class="lm-benefit-list">

                <div>
                    <span>✓</span>
                    Learn difficult topics with peer support
                </div>

                <div>
                    <span>✓</span>
                    Share your knowledge and skills
                </div>

                <div>
                    <span>✓</span>
                    Build meaningful academic connections
                </div>

            </div>

            <a href="register.php" class="lm-btn lm-btn-light">
                Become a member <span>→</span>
            </a>

        </div>


        <div class="lm-benefits-visual reveal">

            <div class="lm-orbit orbit-one"></div>

            <div class="lm-orbit orbit-two"></div>

            <div class="lm-center-circle">

                <span>LM</span>

                <small>LEARNMATE</small>

            </div>

            <div class="lm-orbit-item orbit-item-one">📚</div>

            <div class="lm-orbit-item orbit-item-two">💡</div>

            <div class="lm-orbit-item orbit-item-three">🎓</div>

            <div class="lm-orbit-item orbit-item-four">🤝</div>

        </div>

    </div>

</section>


<!-- ==========================================
     FAQ SECTION
========================================== -->

<section class="lm-section lm-faq-section" id="faq">

    <div class="lm-section-heading reveal">

        <span class="lm-section-label">
            GOT QUESTIONS?
        </span>

        <h2>
            Frequently asked
            <span>questions.</span>
        </h2>

        <p>
            Here are some common questions about LearnMate.
        </p>

    </div>


    <div class="lm-faq-container reveal">


        <div class="lm-faq-item">

            <button class="lm-faq-question"
                    type="button"
                    aria-expanded="false">

                <span>What is LearnMate?</span>

                <span class="lm-faq-toggle">+</span>

            </button>

            <div class="lm-faq-answer">

                <p>
                    LearnMate is a peer tutoring platform that
                    connects students who need academic help
                    with fellow students who have knowledge
                    of particular subjects or topics.
                </p>

            </div>

        </div>


        <div class="lm-faq-item">

            <button class="lm-faq-question"
                    type="button"
                    aria-expanded="false">

                <span>Who can use LearnMate?</span>

                <span class="lm-faq-toggle">+</span>

            </button>

            <div class="lm-faq-answer">

                <p>
                    Students who want to learn from others
                    or share their knowledge as peer tutors
                    can join LearnMate.
                </p>

            </div>

        </div>


        <div class="lm-faq-item">

            <button class="lm-faq-question"
                    type="button"
                    aria-expanded="false">

                <span>How can I find a peer tutor?</span>

                <span class="lm-faq-toggle">+</span>

            </button>

            <div class="lm-faq-answer">

                <p>
                    Visit the Find Tutors page, explore available
                    tutor profiles, and select a tutor who matches
                    your learning requirements.
                </p>

            </div>

        </div>


        <div class="lm-faq-item">

            <button class="lm-faq-question"
                    type="button"
                    aria-expanded="false">

                <span>Can I become a tutor too?</span>

                <span class="lm-faq-toggle">+</span>

            </button>

            <div class="lm-faq-answer">

                <p>
                    Yes. You can join LearnMate and create
                    a tutor profile to share your knowledge
                    and help other students.
                </p>

            </div>

        </div>


        <div class="lm-faq-item">

            <button class="lm-faq-question"
                    type="button"
                    aria-expanded="false">

                <span>Can I track my tutoring sessions?</span>

                <span class="lm-faq-toggle">+</span>

            </button>

            <div class="lm-faq-answer">

                <p>
                    LearnMate provides session management
                    features that help users follow their
                    tutoring request and session status.
                </p>

            </div>

        </div>

    </div>

</section>


<!-- ==========================================
     FINAL CALL TO ACTION
========================================== -->

<section class="lm-cta-section">

    <div class="lm-cta-content reveal">

        <span class="lm-cta-label">
            YOUR JOURNEY STARTS HERE
        </span>

        <h2>
            Ready to learn
            <span>together?</span>
        </h2>

        <p>
            Find your learning partner, share your knowledge,
            and make every learning opportunity count.
        </p>

        <div class="lm-cta-buttons">

            <a href="register.php" class="lm-btn lm-btn-cta">
                Join LearnMate <span>→</span>
            </a>

            <a href="tutors.php" class="lm-cta-link">
                Explore tutors
            </a>

        </div>

    </div>

</section>


<!-- ==========================================
     HOMEPAGE JAVASCRIPT
========================================== -->

<script>

document.addEventListener("DOMContentLoaded", function () {


    /* =====================================
       1. SUBJECT SELECTION
    ===================================== */

    const subjectButtons =
        document.querySelectorAll(".lm-subject");

    const selectedSubject =
        document.getElementById("lmSelectedSubject");

    const subjectDescription =
        document.getElementById("lmSubjectDescription");


    const subjectMessages = {

        Java:
            "Explore Java topics and find a peer who can help you understand them.",

        Python:
            "Discover Python concepts and improve your programming knowledge.",

        Database:
            "Understand database concepts, SQL queries, and data management.",

        Networking:
            "Learn networking concepts, protocols, and communication technologies."

    };


    subjectButtons.forEach(function (button) {

        button.addEventListener("click", function () {

            subjectButtons.forEach(function (item) {

                item.classList.remove("active");

            });

            button.classList.add("active");

            const subject = button.dataset.subject;

            selectedSubject.textContent = subject;

            subjectDescription.textContent =
                subjectMessages[subject];

        });

    });



    /* =====================================
       2. FAQ ACCORDION
    ===================================== */

    const faqItems =
        document.querySelectorAll(".lm-faq-item");


    faqItems.forEach(function (item) {

        const question =
            item.querySelector(".lm-faq-question");


        question.addEventListener("click", function () {

            const isOpen =
                item.classList.contains("open");


            faqItems.forEach(function (faq) {

                faq.classList.remove("open");

                faq.querySelector(".lm-faq-question")
                    .setAttribute("aria-expanded", "false");

            });


            if (!isOpen) {

                item.classList.add("open");

                question.setAttribute("aria-expanded", "true");

            }

        });

    });



    /* =====================================
       3. SCROLL REVEAL ANIMATION
    ===================================== */

    const revealElements =
        document.querySelectorAll(".reveal");


    if ("IntersectionObserver" in window) {

        const revealObserver =
            new IntersectionObserver(

                function (entries, observer) {

                    entries.forEach(function (entry) {

                        if (entry.isIntersecting) {

                            entry.target.classList.add("visible");

                            observer.unobserve(entry.target);

                        }

                    });

                },

                {
                    threshold: 0.12
                }

            );


        revealElements.forEach(function (element) {

            revealObserver.observe(element);

        });

    } else {

        revealElements.forEach(function (element) {

            element.classList.add("visible");

        });

    }



    /* =====================================
       4. SMOOTH SCROLLING
    ===================================== */

    document.querySelectorAll('a[href^="#"]')
        .forEach(function (link) {

            link.addEventListener("click", function (event) {

                const targetId =
                    link.getAttribute("href");

                if (targetId === "#") {
                    return;
                }

                const target =
                    document.querySelector(targetId);

                if (target) {

                    event.preventDefault();

                    target.scrollIntoView({

                        behavior: "smooth",

                        block: "start"

                    });

                }

            });

        });


});

</script>


<?php

// Include footer.
require 'includes/footer.php';

?>
