 <style>
     body {
         padding-top: 0;
         padding-bottom: 0;
     }

     .top-navbar,
     .bottom-nav {
         display: none !important;
     }

     .auth-shell {
         min-height: 100vh;
         display: flex;
     }

     .auth-visual {
         display: none;
         position: relative;
         flex: 1 1 46%;
         overflow: hidden;
         color: #fff;
         background: linear-gradient(155deg, var(--color-primary) 0%, var(--color-primary-dark) 60%, #5C1B14 100%);
         padding: 3rem;
         flex-direction: column;
         justify-content: space-between;
     }

     .auth-visual::before {
         content: "";
         position: absolute;
         right: -90px;
         top: -100px;
         width: 340px;
         height: 340px;
         border-radius: 50%;
         background: radial-gradient(circle at 35% 35%, rgba(217, 164, 65, .45), rgba(217, 164, 65, 0) 70%);
     }

     .auth-visual::after {
         content: "";
         position: absolute;
         left: -70px;
         bottom: -90px;
         width: 260px;
         height: 260px;
         border-radius: 50%;
         background: radial-gradient(circle at 60% 60%, rgba(255, 255, 255, .12), rgba(255, 255, 255, 0) 70%);
     }

     .auth-visual>* {
         position: relative;
         z-index: 1;
     }

     .auth-brand {
         display: flex;
         align-items: center;
         gap: .7rem;
     }

     .auth-brand img {
         width: 42px;
         height: 42px;
         border-radius: 12px;
         background: rgba(255, 255, 255, .16);
         padding: 6px;
     }

     .auth-brand span {
         font-family: var(--font-heading);
         font-size: 1.25rem;
         font-weight: 700;
     }

     .auth-quote {
         max-width: 380px;
     }

     .auth-quote h2 {
         font-family: var(--font-heading);
         font-size: 1.9rem;
         line-height: 1.3;
         color: #fff;
         margin-bottom: .8rem;
     }

     .auth-quote p {
         font-size: .92rem;
         opacity: .85;
         line-height: 1.6;
     }

     .auth-stats {
         display: flex;
         gap: 1.8rem;
         margin-top: 1.6rem;
     }

     .auth-stats div {
         display: flex;
         flex-direction: column;
     }

     .auth-stats strong {
         font-family: var(--font-heading);
         font-size: 1.4rem;
     }

     .auth-stats span {
         font-size: .72rem;
         opacity: .78;
     }

     .auth-form-col {
         flex: 1 1 54%;
         display: flex;
         align-items: center;
         justify-content: center;
         padding: 2rem 1.25rem;
         background: var(--color-bg);
     }

     .auth-card {
         width: 100%;
         max-width: 400px;
     }

     .auth-card-logo {
         display: flex;
         align-items: center;
         gap: .6rem;
         margin-bottom: 1.6rem;
     }

     .auth-card-logo img {
         width: 34px;
         height: 34px;
     }

     .auth-card-logo span {
         font-family: var(--font-heading);
         font-size: 1.08rem;
         font-weight: 700;
         color: var(--color-text);
     }

     .auth-card h1 {
         font-size: 1.5rem;
         margin: 0 0 .35rem;
     }

     .auth-card .sub {
         font-size: .86rem;
         color: var(--color-text-muted);
         margin-bottom: 1.6rem;
     }

     .auth-field {
         margin-bottom: 1rem;
     }

     .auth-field label {
         display: block;
         font-size: .78rem;
         font-weight: 700;
         color: var(--color-text);
         margin-bottom: .4rem;
     }

     .auth-input-wrap {
         display: flex;
         align-items: center;
         gap: .6rem;
         background: var(--color-surface);
         border: 1.5px solid var(--color-border);
         border-radius: var(--radius-md);
         padding: .75rem 1rem;
         transition: border-color .18s var(--ease), box-shadow .18s var(--ease);
     }

     .auth-input-wrap:focus-within {
         border-color: var(--color-primary-light);
         box-shadow: var(--shadow-xs);
     }

     .auth-input-wrap i {
         color: var(--color-text-muted);
         font-size: .92rem;
     }

     .auth-input-wrap input {
         border: 0;
         outline: 0;
         background: transparent;
         flex: 1;
         font-family: var(--font-body);
         font-size: .94rem;
         color: var(--color-text);
     }

     .auth-input-wrap input::placeholder {
         color: var(--color-text-muted);
     }

     .auth-input-wrap .toggle-pass {
         cursor: pointer;
         color: var(--color-text-muted);
     }

     .auth-row-between {
         display: flex;
         align-items: center;
         justify-content: space-between;
         margin: .2rem 0 1.3rem;
         font-size: .8rem;
     }

     .auth-remember {
         display: flex;
         align-items: center;
         gap: .45rem;
         color: var(--color-text-muted);
         cursor: pointer;
     }

     .auth-remember input {
         accent-color: var(--color-primary);
         width: 15px;
         height: 15px;
     }

     .auth-forgot {
         color: var(--color-primary);
         font-weight: 700;
     }

     .auth-forgot:hover {
         text-decoration: underline;
     }

     .auth-submit {
         width: 100%;
         border: 0;
         cursor: pointer;
         background: var(--color-primary);
         color: #fff;
         font-family: var(--font-body);
         font-weight: 700;
         font-size: .96rem;
         padding: .85rem;
         border-radius: var(--radius-pill);
         box-shadow: var(--shadow-primary);
         transition: background .18s var(--ease), transform .18s var(--ease);
     }

     .auth-submit:hover {
         background: var(--color-primary-dark);
         transform: translateY(-1px);
     }

     .auth-divider {
         display: flex;
         align-items: center;
         gap: .8rem;
         margin: 1.4rem 0;
         color: var(--color-text-muted);
         font-size: .78rem;
     }

     .auth-divider::before,
     .auth-divider::after {
         content: "";
         flex: 1;
         height: 1px;
         background: var(--color-border);
     }

     .auth-social {
         display: flex;
         align-items: center;
         justify-content: center;
         gap: .6rem;
         width: 100%;
         border: 1.5px solid var(--color-border-strong);
         background: var(--color-surface);
         border-radius: var(--radius-pill);
         padding: .75rem;
         font-weight: 700;
         font-size: .88rem;
         color: var(--color-text);
         cursor: pointer;
         transition: border-color .18s var(--ease), background .18s var(--ease);
     }

     .auth-social:hover {
         border-color: var(--color-primary-light);
         background: var(--color-primary-tint);
     }

     .auth-social i {
         color: #EA4335;
         font-size: 1rem;
     }

     .auth-switch {
         text-align: center;
         margin-top: 1.6rem;
         font-size: .86rem;
         color: var(--color-text-muted);
     }

     .auth-switch a {
         color: var(--color-primary);
         font-weight: 700;
     }

     .auth-switch a:hover {
         text-decoration: underline;
     }

     @media (min-width:992px) {
         .auth-visual {
             display: flex;
         }
     }
 </style>
