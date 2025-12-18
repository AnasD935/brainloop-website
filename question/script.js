document.addEventListener('DOMContentLoaded', () => {
    const quizTextElement = document.querySelector('.quiz_text');
    const answersListElement = document.querySelector('.answers-list');
    const checkAnswerButton = document.querySelector('.correct_answer');

    function setInputWidthToText(inputElement, text) {
        const span = document.createElement('span');
        const style = window.getComputedStyle(inputElement);

        span.style.visibility = 'hidden';
        span.style.whiteSpace = 'pre';
        span.style.fontFamily = style.fontFamily;
        span.style.fontSize = style.fontSize;
        span.style.fontWeight = style.fontWeight;
        span.style.fontStyle = style.fontStyle;
        span.style.letterSpacing = style.letterSpacing;
        span.style.padding = '0';
        span.style.border = '0';
        span.textContent = text;

        document.body.appendChild(span);
        const textWidth = span.getBoundingClientRect().width;
        document.body.removeChild(span);

        const horizontalPadding = parseFloat(style.paddingLeft) + parseFloat(style.paddingRight);
        const horizontalBorder = parseFloat(style.borderLeftWidth) + parseFloat(style.borderRightWidth);

        inputElement.style.width = `${Math.ceil(textWidth + horizontalPadding + horizontalBorder)}px`;
    }

    function renderQuiz() {
        quizTextElement.textContent = quizData.question_text;
        answersListElement.innerHTML = '';

        if (quizData.question_type === 'mcq') {
            quizData.answers.forEach((answer, index) => {
                const li = document.createElement('li');
                const radioId = `a_${index + 1}`;
                li.innerHTML = `
                    <input type="radio" id="${radioId}" name="selection" data-is-correct="${answer.is_correct ? 'true' : 'false'}">
                    <label for="${radioId}" class="option_text">${answer.text}</label>
                    <svg width="20" height="20">
                        <polyline class="tick" points="4,9 8,13 14,5" />
                    </svg>
                `;
                li.addEventListener('click', () => {
                    li.querySelector('input[type="radio"]').checked = true;
                });
                answersListElement.appendChild(li);
            });
        } else if (quizData.question_type === 'short') {
            const answer = quizData.answers[0];
            const li = document.createElement('li');
            li.innerHTML = `
                <input type="text"
                       id="shortAnswerInput"
                       maxlength="${answer.text.length}"
                       placeholder="${'_'.repeat(answer.text.length)}"
                       autocomplete="off"
                       style="
                           font-family: monospace;
                           font-size: 16px;
                           border: none;
                           border-bottom: 2px solid #00E098;
                           outline: none;
                           background: transparent;
                           color: #1E1E1E;
                           padding: 4px 0;
                           box-sizing: content-box;
                       "
                />
            `;
            answersListElement.appendChild(li);

            const shortInput = document.getElementById('shortAnswerInput');
            setInputWidthToText(shortInput, answer.text);
            shortInput.focus();

            shortInput.addEventListener('input', (e) => {
                if (e.target.value.length > answer.text.length) {
                    e.target.value = e.target.value.slice(0, answer.text.length);
                }
            });
        }
    }

    function handleCheckAnswer() {
        const form = document.getElementById('quizForm');
        const questionIdInput = document.getElementById('questionIdInput');
        const selectedAnswerInput = document.getElementById('selectedAnswerInput');
        const isCorrectInput = document.getElementById('isCorrectInput');

        let isCorrect = false;
        let selectedAnswerId = null;

        if (quizData.question_type === 'mcq') {
            const selectedRadio = document.querySelector('input[name="selection"]:checked');
            if (!selectedRadio) { alert("Please select an answer."); return; }
            const selectedIndex = Array.from(document.querySelectorAll('input[name="selection"]')).indexOf(selectedRadio);
            const selectedAnswer = quizData.answers[selectedIndex];
            selectedAnswerId = selectedAnswer.id;
            isCorrect = selectedAnswer.is_correct;

            if (!isCorrect) {
                quizData.answers.forEach((answer, idx) => {
                    if (answer.is_correct) {
                        const correctLabel = document.querySelector(`label[for="a_${idx + 1}"]`);
                        if (correctLabel) correctLabel.style.color = '#00E098';
                    }
                });
            }
        } else if (quizData.question_type === 'short') {
            const input = document.getElementById('shortAnswerInput');
            if (!input || input.value.trim() === '') {
                alert("Please type your answer.");
                return;
            }
            const userAnswer = input.value.trim();
            const correctAnswer = quizData.answers[0].text;
            selectedAnswerId = quizData.answers[0].id;
            isCorrect = (userAnswer === correctAnswer);

            if (!isCorrect) {
                input.style.color = 'red';
                const correctSpan = document.createElement('span');
                correctSpan.textContent = `  Correct: ${correctAnswer}`;
                correctSpan.style.color = '#00E098';
                correctSpan.style.fontWeight = 'bold';
                input.parentElement.appendChild(correctSpan);
            }
        }

        questionIdInput.value = quizData.id;
        selectedAnswerInput.value = selectedAnswerId;
        isCorrectInput.value = isCorrect ? '1' : '0';

        checkAnswerButton.textContent = isCorrect ? 'CORRECT!' : 'INCORRECT!';

        // Submit after a small delay so user can see the result
        setTimeout(() => {
            form.submit();
        }, 1000); // 1 second delay
    }

    renderQuiz();
    checkAnswerButton.addEventListener('click', handleCheckAnswer);
});
