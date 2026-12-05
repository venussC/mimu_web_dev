<style>

    .mc-head,
    .mc-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        margin-bottom: 16px;
    }

    .mc-head h1 {
        color: #15243f;
        font-family: 'Fredoka', sans-serif;
    }

    .mc-card {
        background: white;
        border: 1px solid #e8e3dd;
        border-radius: 18px;
        padding: 24px;
        margin: 16px 0;
        color: #15243f;
    }

    .mc-card h3 {
        font-family: 'Fredoka', sans-serif;
        font-weight: 500;
    }

    .mc-card p {
        line-height: 1.6;
        margin: 12px 0;
    }

    .mc-btn {
        display: inline-block;
        background: #ffeadc;
        color: #984724;
        border: 0;
        border-radius: 10px;
        padding: 12px 18px;
        font: inherit;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
        transition: background 0.2s;
    }

    .mc-btn:hover {
        background: #ffdbc6;
    }

    .mc-secondary {
        background: #eeeae4;
        color: #15243f;
    }

    .mc-pill {
        background: #fff0e7;
        color: #984724;
        padding: 7px 12px;
        border-radius: 10px;
        font-size: 13px;
        font-weight: 700;
    }

    .mc-pill.published {
        background: #e3f3e8;
        color: #32734c;
    }

    .mc-pill.draft {
        background: #fff3cd;
        color: #856404;
    }

    .mc-card label {
        display: block;
        font-weight: 700;
        margin: 12px 0;
    }

    .mc-card input:not([type=checkbox]),
    .mc-card textarea,
    .mc-card select {
        display: block;
        width: 100%;
        box-sizing: border-box;
        background: #faf8f4;
        border: 1px solid #dedad4;
        border-radius: 10px;
        padding: 12px;
        margin-top: 8px;
        font: inherit;
        color: #15243f;
    }

    .mc-card textarea {
        resize: vertical;
    }

    .mc-card input[type=checkbox] {
        accent-color: #b85d38;
        width: 17px;
        height: 17px;
        margin-right: 8px;
    }

    .mc-targets {
        display: grid;
        grid-template-columns:
            repeat(auto-fit, minmax(220px, 1fr));
        gap: 8px;
    }

    .mc-targets label {
        display: flex;
        align-items: center;
        background: #fff8f3;
        padding: 12px;
        border-radius: 10px;
        margin: 0;
        cursor: pointer;
    }

    .mc-actions {
        justify-content: flex-start;
        margin-top: 24px;
    }

    .mc-date {
        background: #fff8f3;
        padding: 12px 16px;
        border-radius: 12px;
        color: #984724;
    }

    .mc-empty {
        text-align: center;
        padding: 45px 20px;
        color: #687386;
    }

    .mc-description {
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    @media (max-width: 600px) {

        .mc-card {
            padding: 16px;
        }

        .mc-targets {
            grid-template-columns: 1fr;
        }

        .mc-actions .mc-btn {
            width: 100%;
            text-align: center;
        }
    }

</style>