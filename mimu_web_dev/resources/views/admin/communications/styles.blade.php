
<style>

    .ac-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        margin-bottom: 24px;
        border-left: 4px solid #14243e;
        padding-left: 16px;
    }

    .ac-header h1 {
        margin: 0 0 6px;
        color: #14243e;
    }

    .ac-header p {
        margin: 0;
        color: #7d8590;
    }

    .ac-btn {
        display: inline-flex;
        justify-content: center;
        align-items: center;
        gap: 8px;
        padding: 12px 18px;
        border: 0;
        border-radius: 10px;
        background: #ff9b71;
        color: #fff;
        font: inherit;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        cursor: pointer;
    }

    .ac-btn:hover {
        background: #ef8b61;
    }

    .ac-secondary {
        background: #f0f0ed;
        color: #14243e;
    }

    .ac-secondary:hover {
        background: #e7e7e4;
    }

    .ac-navy {
        background: #14243e;
        color: white;
    }

    .ac-navy:hover {
        background: #253b59;
    }

    .ac-summary {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 24px;
    }

    .ac-stat {
        background: #fff;
        border: 1px solid #e9e9e9;
        border-radius: 18px;
        padding: 20px;
    }

    .ac-stat span {
        display: block;
        color: #77808b;
        font-size: 14px;
    }

    .ac-stat strong {
        display: block;
        font-size: 32px;
        color: #14243e;
        margin-top: 8px;
    }

    .ac-panel {
        background: white;
        border: 1px solid #e7e7e7;
        border-radius: 18px;
        padding: 22px;
        margin-bottom: 20px;
    }

    .ac-panel h3 {
        color: #14243e;
        margin: 0 0 16px;
    }

    .ac-filters {
        display: grid;
        grid-template-columns: 1.5fr 1fr 1fr auto;
        align-items: end;
        gap: 14px;
    }

    .ac-field {
        margin-bottom: 16px;
    }

    .ac-filters .ac-field {
        margin-bottom: 0;
    }

    .ac-field label {
        display: block;
        color: #14243e;
        font-size: 14px;
        font-weight: 700;
        margin-bottom: 8px;
    }

    .ac-field input,
    .ac-field select,
    .ac-field textarea {
        width: 100%;
        min-width: 0;
        box-sizing: border-box;
        border: 1px solid #dedede;
        border-radius: 10px;
        padding: 12px;
        background: white;
        color: #14243e;
        font: inherit;
        font-size: 14px;
    }

    .ac-field textarea {
        resize: vertical;
        min-height: 150px;
    }

    .ac-field input:focus,
    .ac-field select:focus,
    .ac-field textarea:focus {
        outline: 2px solid #ffd4b9;
        border-color: #ff9b71;
    }

    .ac-list {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 18px;
    }

    .ac-item {
        background: #fff;
        border: 1px solid #e8e8e8;
        border-radius: 18px;
        padding: 22px;
        min-width: 0;
    }

    .ac-item-top {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
    }

    .ac-item h3 {
        color: #14243e;
        font-size: 18px;
        margin: 0 0 10px;
    }

    .ac-pill {
        display: inline-block;
        padding: 6px 11px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
    }

    .ac-published {
        background: #e4f3e9;
        color: #397650;
    }

    .ac-draft {
        background: #fff0d7;
        color: #a47725;
    }

    .ac-neutral {
        background: #eaf0f6;
        color: #60738a;
    }

    .ac-description {
        color: #536071;
        line-height: 1.7;
        font-size: 14px;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .ac-meta {
        display: flex;
        flex-direction: column;
        gap: 8px;
        color: #77808c;
        font-size: 13px;
        padding-top: 15px;
        margin-top: 15px;
        border-top: 1px solid #eee;
    }

    .ac-meta strong {
        color: #14243e;
    }

    .ac-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
        margin-top: 18px;
    }

    .ac-empty {
        padding: 45px 20px;
        text-align: center;
        color: #7d8590;
    }

    .ac-empty h3 {
        color: #14243e;
    }

    .ac-form {
        max-width: 1000px;
    }

    .ac-two {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }

    .ac-target {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 13px;
        border: 1px solid #e7e7e7;
        border-radius: 10px;
        background: #fffdfa;
        color: #14243e;
        font-size: 14px;
        cursor: pointer;
    }

    .ac-target input {
        width: 17px;
        height: 17px;
        accent-color: #ed9669;
        flex-shrink: 0;
    }

    .ac-targets {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin: 12px 0 18px;
    }

    .ac-help {
        font-size: 13px;
        color: #7d8590;
        line-height: 1.6;
    }

    .ac-audience-title {
        font-size: 14px;
        font-weight: 800;
        color: #14243e;
        margin: 20px 0 10px;
    }

    .ac-hidden {
        display: none !important;
    }

    .ac-calendar-layout {
        display: grid;
        grid-template-columns: minmax(0, 2fr) minmax(260px, 1fr);
        gap: 18px;
        align-items: start;
    }

    .ac-calendar-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 12px;
        margin-bottom: 20px;
    }

    .ac-calendar-head h2 {
        margin: 0;
        color: #14243e;
        font-size: 22px;
    }

    .ac-calendar-scroll {
        overflow-x: auto;
    }

    .ac-calendar {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 6px;
        min-width: 480px;
    }

    .ac-weekday {
        text-align: center;
        padding: 10px 0;
        color: #77808c;
        font-weight: 700;
        font-size: 13px;
    }

    .ac-day {
        display: block;
        min-height: 95px;
        padding: 8px;
        border: 1px solid #eee;
        border-radius: 10px;
        text-decoration: none;
        background: #fff;
        color: #14243e;
        overflow: hidden;
    }

    .ac-day:hover {
        border-color: #ff9b71;
    }

    .ac-day-other {
        background: #f7f7f7;
        color: #b1b5bd;
    }

    .ac-day-selected {
        background: #14243e;
        color: #fff;
        border-color: #14243e;
    }

    .ac-day-today {
        box-shadow: inset 0 0 0 2px #ff9b71;
    }

    .ac-day-number {
        font-weight: 800;
        font-size: 13px;
    }

    .ac-event {
        display: block;
        background: #ffdbc4;
        color: #855032;
        border-radius: 5px;
        padding: 4px 6px;
        margin-top: 5px;
        font-size: 10px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .ac-event-draft {
        background: #fff0d7;
        color: #a47725;
    }

    .ac-event-other {
        background: #eaf0f6;
        color: #60738a;
    }

    .ac-day-details {
        padding: 15px 0;
        border-bottom: 1px solid #eee;
    }

    .ac-day-details:last-child {
        border-bottom: 0;
    }

    .ac-day-details h4 {
        color: #14243e;
        margin: 10px 0;
    }

    .ac-pagination {
        display: flex;
        align-items: center;
        justify-content: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 24px;
    }

    @media (max-width: 1100px) {

        .ac-calendar-layout {
            grid-template-columns: 1fr;
        }

        .ac-filters {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 650px) {

        .ac-list,
        .ac-two,
        .ac-targets,
        .ac-filters {
            grid-template-columns: 1fr;
        }

        .ac-summary {
            gap: 8px;
        }

        .ac-stat {
            padding: 12px;
        }

        .ac-stat strong {
            font-size: 24px;
        }

        .ac-panel {
            padding: 15px;
        }
    }

</style>
